# ==============================================================================
# MikroTik RouterOS v7.18+ Monitoring Ingest Script
# Fitur:
#   - Auto-Detect WAN/ISP (Interface List "WAN" / Route 0.0.0.0/0)
#   - Monitoring Client DHCP Leases + Koneksi/Domain (DNS Cache)
#   - Auto-Blokir Client dari Dashboard via /ip firewall address-list
# Paste ke Winbox -> New Terminal
# ==============================================================================

/system script remove [find name="monitoring-mikrotik-ingest"]
/system script add name="monitoring-mikrotik-ingest" policy=read,write,test,policy source={
    # --- Konfigurasi Server & Token ---
    :local apiUrl "https://DOMAIN_HOSTING/api/ingest"
    :local blockedUrl "https://DOMAIN_HOSTING/api/blocked-clients"
    :local apiToken "YOUR_ROUTER_API_TOKEN"

    # --- Interface WAN utama untuk traffic ("auto" = pilih otomatis dari jalur WAN aktif) ---
    :local wanIface "auto"

    # --- IP target ping default untuk cek koneksi internet tiap ISP ---
    :local defaultPingTarget "8.8.8.8"

    # --- Monitor Client DHCP Leases (true/false) ---
    :local monitorClients true

    # --- Opsional: Override manual {label; interface; vrf-atau-table; ping-target} ---
    :local manualIspList [:toarray ""]

    # --- Helper: Bersihkan karakter kutip/backslash agar JSON selalu valid ---
    :local cleanStr do={
        :local s [:tostr $val]
        :local out ""
        :if ([:len $s] > 0) do={
            :for i from=0 to=([:len $s] - 1) do={
                :local ch [:pick $s $i ($i + 1)]
                :if ($ch != "\"" && $ch != "\\") do={
                    :set out ($out . $ch)
                }
            }
        }
        :return $out
    }

    # --- Ambil Resource Sistem ---
    :local res [/system resource get]
    :local boardName [$cleanStr val=($res->"board-name")]
    :local rosVersion [$cleanStr val=($res->"version")]
    :local uptime [:tostr ($res->"uptime")]
    :local cpuLoad ($res->"cpu-load")
    :local freeMem ($res->"free-memory")
    :local totalMem ($res->"total-memory")

    # --- Ambil Serial Number (aman untuk CHR/x86) ---
    :local serialNumber "N/A"
    :do {
        :set serialNumber [$cleanStr val=[/system routerboard get serial-number]]
    } on-error={
        :set serialNumber "N/A"
    }

    # --- Helper: Ambil label dari comment interface (jika ada), fallback ke nama interface ---
    :local getIfLabel do={
        :local lbl $ifName
        :do {
            :local ifId [:pick [/interface find name=$ifName] 0]
            :if ([:typeof $ifId] = "id") do={
                :local cmt [:tostr [/interface get $ifId comment]]
                :if ([:len $cmt] > 0) do={
                    :set lbl $cmt
                }
            }
        } on-error={}
        :return $lbl
    }

    # --- Helper: Probe 1 ISP dan kembalikan JSON object ---
    :local probeIsp do={
        :local received 0
        :local totalMs 0
        :local pingStatus "down"
        :local latencyJson "null"
        :local results [:toarray ""]
        :local effectiveTarget $target

        :local ifRunning false
        :do {
            :local ifId [:pick [/interface find name=$iface] 0]
            :if ([:typeof $ifId] = "id") do={
                :set ifRunning ([/interface get $ifId running] = true)
            }
        } on-error={}

        :if ($ifRunning = true) do={
            :if ($rtable != "main" && $rtable != "") do={
                :do {
                    :set results [/ping $target count=3 vrf=$rtable as-value]
                } on-error={
                    :do {
                        :local addrId [:pick [/ip address find interface=$iface disabled=no] 0]
                        :if ([:typeof $addrId] = "id") do={
                            :local addrCidr [/ip address get $addrId address]
                            :local slashPos [:find $addrCidr "/"]
                            :local srcIp $addrCidr
                            :if ([:typeof $slashPos] = "num") do={
                                :set srcIp [:pick $addrCidr 0 $slashPos]
                            }
                            :set results [/ping $target count=3 src-address=$srcIp as-value]
                        }
                    } on-error={}
                }
            } else={
                :if ($isActive = true) do={
                    :do {
                        :set results [/ping $target count=3 as-value]
                    } on-error={}
                }
            }

            :if ([:len $results] = 0 && [:len $gwIp] > 0) do={
                :set effectiveTarget $gwIp
                :do {
                    :set results [/ping $gwIp count=3 as-value]
                } on-error={}
            }
        }

        :foreach r in=$results do={
            :if ([:typeof ($r->"time")] = "time") do={
                :set received ($received + 1)
                :local tStr [:tostr ($r->"time")]
                :local colonPos [:find $tStr ":"]
                :local msPos [:find $tStr "ms"]

                :if ([:typeof $colonPos] = "num") do={
                    :local secPart [:tonum [:pick $tStr 6 8]]
                    :local msStr [:pick $tStr 9 12]
                    :local msPart 0
                    :if ([:len $msStr] > 0) do={
                        :set msPart [:tonum $msStr]
                    }
                    :set totalMs ($totalMs + ($secPart * 1000) + $msPart)
                } else={
                    :if ([:typeof $msPos] = "num") do={
                        :set totalMs ($totalMs + [:tonum [:pick $tStr 0 $msPos]])
                    } else={
                        :set totalMs ($totalMs + 1)
                    }
                }
            }
        }

        :if ($received > 0) do={
            :set pingStatus "up"
            :local avgMs ($totalMs / $received)
            :set latencyJson [:tostr $avgMs]
        }

        :local gwJson ""
        :if ([:len $gwIp] > 0) do={
            :set gwJson (",\"gateway_ip\":\"" . $gwIp . "\"")
        }

        :return ("{\"label\":\"" . $label . "\",\"interface\":\"" . $iface . "\"" . $gwJson . ",\"ping_target\":\"" . $effectiveTarget . "\",\"latency_ms\":" . $latencyJson . ",\"status\":\"" . $pingStatus . "\"}")
    }

    # --- 1. Sync daftar IP yang diblokir dari Dashboard ---
    :local blockedCsv ""
    :do {
        :local blkRes [/tool fetch url=$blockedUrl http-method=get http-header-field=("X-API-Token: " . $apiToken) as-value output=user]
        :set blockedCsv [:tostr ($blkRes->"data")]
    } on-error={}

    :local desiredBlocked [:toarray $blockedCsv]
    :if ([:len $blockedCsv] = 0) do={
        :set desiredBlocked [:toarray ""]
    }

    # Hapus IP dari address-list monitoring_blocked jika sudah dibuka blokirnya di dashboard
    :do {
        :foreach addrId in=[/ip firewall address-list find list="monitoring_blocked"] do={
            :local curIp [:tostr [/ip firewall address-list get $addrId address]]
            :local keep false
            :foreach dIp in=$desiredBlocked do={
                :if ($dIp = $curIp) do={ :set keep true }
            }
            :if ($keep = false) do={
                /ip firewall address-list remove $addrId
            }
        }
    } on-error={}

    # Tambahkan IP baru ke monitoring_blocked dan putus koneksi aktifnya
    :foreach dIp in=$desiredBlocked do={
        :if ([:len $dIp] > 0) do={
            :do {
                :if ([:len [/ip firewall address-list find list="monitoring_blocked" address=$dIp]] = 0) do={
                    /ip firewall address-list add list="monitoring_blocked" address=$dIp comment="Blocked via monitoring-mikrotik"
                }
                /ip firewall connection remove [find src-address~("^" . $dIp . ":")]
            } on-error={}
        }
    }

    # Kumpulkan daftar IP yang benar-benar aktif di address-list monitoring_blocked
    :local appliedBlockedJson ""
    :local firstBlk true
    :do {
        :foreach addrId in=[/ip firewall address-list find list="monitoring_blocked" disabled=no] do={
            :local bIp [:tostr [/ip firewall address-list get $addrId address]]
            :if (!$firstBlk) do={ :set appliedBlockedJson ($appliedBlockedJson . ",") }
            :set firstBlk false
            :set appliedBlockedJson ($appliedBlockedJson . "\"" . $bIp . "\"")
        }
    } on-error={}

    # --- 2. Deteksi & Probe Multi-ISP ---
    :local defRoutes [:toarray ""]
    :do {
        :set defRoutes [/ip route print detail as-value where dst-address="0.0.0.0/0" disabled=no]
    } on-error={}

    :local ispJson ""
    :local firstIsp true
    :local seenIfaces "|"
    :local detectedWanIface ""

    :if ([:len $manualIspList] > 0) do={
        :foreach isp in=$manualIspList do={
            :local ifLabel [$cleanStr val=($isp->0)]
            :local ifName ($isp->1)
            :local rtable ($isp->2)
            :local target ($isp->3)
            :if ([:len $detectedWanIface] = 0) do={
                :set detectedWanIface $ifName
            }
            :local itemJson [$probeIsp label=$ifLabel iface=$ifName rtable=$rtable target=$target gwIp="" isActive=true]
            :if (!$firstIsp) do={ :set ispJson ($ispJson . ",") }
            :set firstIsp false
            :set ispJson ($ispJson . $itemJson)
        }
    } else={
        :local wanMembers [:toarray ""]
        :do {
            :set wanMembers [/interface list member print as-value where list="WAN" disabled=no]
        } on-error={}

        :if ([:len $wanMembers] > 0) do={
            :foreach wm in=$wanMembers do={
                :local ifName [:tostr ($wm->"interface")]
                :if ([:len $ifName] > 0 && [:pick $ifName 0 1] != "*" && $ifName != "lo") do={
                    :if ([:typeof [:find $seenIfaces ("|" . $ifName . "|")]] != "num") do={
                        :set seenIfaces ($seenIfaces . $ifName . "|")
                        :local matchedTable "main"
                        :local matchedGw ""
                        :local matchedActive false

                        :foreach rt in=$defRoutes do={
                            :local immGw [:tostr ($rt->"immediate-gw")]
                            :local gwField [:tostr ($rt->"gateway")]
                            :local rawGw $immGw
                            :if ([:len $rawGw] = 0) do={ :set rawGw $gwField }

                            :local rtIf ""
                            :local rtGwIp ""
                            :local pctPos [:find $rawGw "%"]
                            :if ([:typeof $pctPos] = "num") do={
                                :set rtGwIp [:pick $rawGw 0 $pctPos]
                                :set rtIf [:pick $rawGw ($pctPos + 1) [:len $rawGw]]
                            } else={
                                :set rtIf $rawGw
                            }

                            :if ($rtIf = $ifName) do={
                                :local tbl [:tostr ($rt->"routing-table")]
                                :if ([:len $tbl] = 0) do={ :set tbl "main" }
                                :local isRtActive (($rt->"active") = true)

                                :if ($isRtActive = true) do={
                                    :set matchedActive true
                                    :if ([:len $rtGwIp] > 0) do={ :set matchedGw $rtGwIp }
                                    :if ($tbl != "main" || $matchedTable = "main") do={
                                        :set matchedTable $tbl
                                    }
                                }
                            }
                        }

                        :if ([:len $detectedWanIface] = 0 && $matchedActive = true) do={
                            :set detectedWanIface $ifName
                        }
                        :if ([:len $detectedWanIface] = 0) do={
                            :set detectedWanIface $ifName
                        }

                        :local ifLabel [$cleanStr val=[$getIfLabel ifName=$ifName]]
                        :local itemJson [$probeIsp label=$ifLabel iface=$ifName rtable=$matchedTable target=$defaultPingTarget gwIp=$matchedGw isActive=$matchedActive]
                        :if (!$firstIsp) do={ :set ispJson ($ispJson . ",") }
                        :set firstIsp false
                        :set ispJson ($ispJson . $itemJson)
                    }
                }
            }
        } else={
            :foreach rt in=$defRoutes do={
                :local immGw [:tostr ($rt->"immediate-gw")]
                :local gwField [:tostr ($rt->"gateway")]
                :local rawGw $immGw
                :if ([:len $rawGw] = 0) do={ :set rawGw $gwField }

                :local commaPos [:find $rawGw ","]
                :if ([:typeof $commaPos] = "num") do={
                    :set rawGw [:pick $rawGw 0 $commaPos]
                }

                :local ifName ""
                :local gwIp ""
                :local pctPos [:find $rawGw "%"]
                :if ([:typeof $pctPos] = "num") do={
                    :set gwIp [:pick $rawGw 0 $pctPos]
                    :set ifName [:pick $rawGw ($pctPos + 1) [:len $rawGw]]
                } else={
                    :if ([:len $rawGw] > 0) do={
                        :local ifCheck [/interface find name=$rawGw]
                        :if ([:len $ifCheck] > 0) do={
                            :set ifName $rawGw
                        }
                    }
                }

                :if ([:len $ifName] > 0 && [:pick $ifName 0 1] != "*" && $ifName != "lo") do={
                    :if ([:typeof [:find $seenIfaces ("|" . $ifName . "|")]] != "num") do={
                        :set seenIfaces ($seenIfaces . $ifName . "|")
                        :local rtable [:tostr ($rt->"routing-table")]
                        :if ([:len $rtable] = 0) do={ :set rtable "main" }
                        :local isActive (($rt->"active") = true)

                        :if ([:len $detectedWanIface] = 0 && $isActive = true) do={
                            :set detectedWanIface $ifName
                        }

                        :local ifLabel [$cleanStr val=[$getIfLabel ifName=$ifName]]
                        :local itemJson [$probeIsp label=$ifLabel iface=$ifName rtable=$rtable target=$defaultPingTarget gwIp=$gwIp isActive=$isActive]
                        :if (!$firstIsp) do={ :set ispJson ($ispJson . ",") }
                        :set firstIsp false
                        :set ispJson ($ispJson . $itemJson)
                    }
                }
            }
        }
    }

    # --- 3. Tentukan interface WAN & ambil Traffic WAN (bps) ---
    :if ($wanIface = "auto" || $wanIface = "") do={
        :if ([:len $detectedWanIface] > 0) do={
            :set wanIface $detectedWanIface
        } else={
            :set wanIface "ether1"
        }
    }

    :local wanRxBps 0
    :local wanTxBps 0
    :do {
        :local traffic [/interface monitor-traffic $wanIface once as-value]
        :set wanRxBps ($traffic->"rx-bits-per-second")
        :set wanTxBps ($traffic->"tx-bits-per-second")
    } on-error={}

    # --- 4. Monitoring Client DHCP Leases + Koneksi Aktif & Domain (DNS Cache) ---
    :local clientsJson ""
    :local firstClient true

    :if ($monitorClients = true) do={
        :local leases [:toarray ""]
        :do {
            :set leases [/ip dhcp-server lease print as-value where disabled=no]
        } on-error={}

        :foreach lease in=$leases do={
            :if ([:len $clientsJson] < 40000) do={
                :local cIp [:tostr ($lease->"address")]
                :local cMac [:tostr ($lease->"mac-address")]
                :local cStatus [:tostr ($lease->"status")]

                :if ([:len $cIp] > 0 && [:len $cMac] > 0) do={
                    :local cHost [$cleanStr val=($lease->"host-name")]
                    :local cComment [$cleanStr val=($lease->"comment")]
                    :local cServer [$cleanStr val=($lease->"server")]
                    :local cExpires [$cleanStr val=($lease->"expires-after")]

                    :local activeConns 0
                    :local actsJson ""
                    :local firstAct true

                    :if ($cStatus = "bound") do={
                        :local conns [:toarray ""]
                        :do {
                            :set conns [/ip firewall connection print as-value where src-address~("^" . $cIp . ":")]
                        } on-error={}

                        :set activeConns [:len $conns]
                        :local seenDst "|"
                        :local actCount 0

                        :foreach cn in=$conns do={
                            :if ($actCount < 5) do={
                                :local dstRaw [:tostr ($cn->"dst-address")]
                                :local proto [:tostr ($cn->"protocol")]
                                :if ([:len $proto] = 0) do={ :set proto "tcp" }

                                :local dstIp $dstRaw
                                :local dstPort "null"
                                :local colPos [:find $dstRaw ":"]
                                :if ([:typeof $colPos] = "num") do={
                                    :set dstIp [:pick $dstRaw 0 $colPos]
                                    :set dstPort [:pick $dstRaw ($colPos + 1) [:len $dstRaw]]
                                }

                                :local dstKey ("|" . $dstIp . ":" . $dstPort . "|")
                                :if ([:typeof [:find $dstIp "."]] = "num" && [:typeof [:find $seenDst $dstKey]] != "num") do={
                                    :set seenDst ($seenDst . $dstIp . ":" . $dstPort . "|")
                                    :set actCount ($actCount + 1)

                                    :local domainName ""
                                    :do {
                                        :local dnsId [:pick [/ip dns cache find where data=$dstIp type="A"] 0]
                                        :if ([:typeof $dnsId] = "id") do={
                                            :set domainName [$cleanStr val=[/ip dns cache get $dnsId name]]
                                        }
                                    } on-error={}

                                    :if (!$firstAct) do={ :set actsJson ($actsJson . ",") }
                                    :set firstAct false
                                    :set actsJson ($actsJson . "{\"domain\":\"" . $domainName . "\",\"dst_address\":\"" . $dstIp . "\",\"dst_port\":" . $dstPort . ",\"protocol\":\"" . $proto . "\"}")
                                }
                            }
                        }
                    }

                    :if (!$firstClient) do={ :set clientsJson ($clientsJson . ",") }
                    :set firstClient false
                    :set clientsJson ($clientsJson . "{\"ip_address\":\"" . $cIp . "\",\"mac_address\":\"" . $cMac . "\",\"hostname\":\"" . $cHost . "\",\"comment\":\"" . $cComment . "\",\"dhcp_server\":\"" . $cServer . "\",\"status\":\"" . $cStatus . "\",\"expires_after\":\"" . $cExpires . "\",\"active_connections\":" . $activeConns . ",\"activities\":[" . $actsJson . "]}")
                }
            }
        }
    }

    # --- 5. Susun JSON Payload & Kirim ke Server ---
    :local payload ("{\"board_name\":\"" . $boardName . "\",\"ros_version\":\"" . $rosVersion . "\",\"serial_number\":\"" . $serialNumber . "\",\"uptime\":\"" . $uptime . "\",\"cpu_load\":" . $cpuLoad . ",\"free_memory\":" . $freeMem . ",\"total_memory\":" . $totalMem . ",\"wan_rx_bps\":" . $wanRxBps . ",\"wan_tx_bps\":" . $wanTxBps . ",\"applied_blocked_ips\":[" . $appliedBlockedJson . "],\"isps\":[" . $ispJson . "],\"clients\":[" . $clientsJson . "]}")

    :do {
        /tool fetch url=$apiUrl http-method=post http-header-field=("Content-Type: application/json,X-API-Token: " . $apiToken) http-data=$payload output=none
    } on-error={
        :log warning "monitoring-mikrotik: gagal mengirim metrik ke server"
    }
}

# --- Pasang Firewall Rule untuk Blokir Client (otomatis di urutan paling atas) ---
/ip firewall filter remove [find comment="monitoring-mikrotik: block client"]
:if ([:len [/ip firewall filter find]] > 0) do={
    /ip firewall filter add chain=forward src-address-list=monitoring_blocked action=drop comment="monitoring-mikrotik: block client" place-before=0
} else={
    /ip firewall filter add chain=forward src-address-list=monitoring_blocked action=drop comment="monitoring-mikrotik: block client"
}

# --- Scheduler tiap 1 menit ---
/system scheduler remove [find name="monitoring-mikrotik-scheduler"]
/system scheduler add name="monitoring-mikrotik-scheduler" interval=1m start-time=startup on-event="/system script run monitoring-mikrotik-ingest" policy=read,write,test,policy

# --- Jalankan sekali langsung untuk uji coba ---
/system script run monitoring-mikrotik-ingest
