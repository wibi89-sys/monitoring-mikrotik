# ==============================================================================
# MikroTik RouterOS v7.18+ Monitoring Ingest Script (Ultra-Ringan & Anti-Hang)
# Fitur:
#   - Auto-Detect WAN/ISP (Interface List "WAN" / Route 0.0.0.0/0)
#   - Monitoring Client DHCP Leases + Auto-Blokir Client via Firewall Address-List
#   - Overlap Lock (mencegah job bertumpuk jika run sebelumnya masih berjalan)
# Paste ke Winbox -> New Terminal
# ==============================================================================

/system script remove [find name="monitoring-mikrotik-ingest"]
/system script add name="monitoring-mikrotik-ingest" policy=read,write,test,policy source={
    # --- Overlap Lock: jangan jalankan jika job sebelumnya masih aktif ---
    :if ([/system script job print count-only where script="monitoring-mikrotik-ingest"] > 1) do={
        :log warning "monitoring-mikrotik: skip, job sebelumnya masih berjalan"
    } else={

    # --- Konfigurasi Server & Token ---
    :local apiUrl "https://DOMAIN_HOSTING/api/ingest"
    :local apiToken "YOUR_ROUTER_API_TOKEN"

    # --- Interface WAN utama untuk traffic ("auto" = pilih otomatis dari jalur WAN aktif) ---
    :local wanIface "auto"

    # --- IP target ping default untuk cek koneksi internet tiap ISP ---
    :local defaultPingTarget "8.8.8.8"

    # --- Monitoring Client DHCP Leases & Aktivitas ---
    # monitorClientActivity mengambil maks 60 koneksi terbaru & otomatis dilewati jika CPU >= 50% atau koneksi >= 2000.
    # Ubah ke false jika ingin mematikan tracking aktivitas koneksi sepenuhnya.
    :local monitorClients true
    :local monitorClientActivity true

    # --- Opsional: Override manual {label; interface; vrf-atau-table; ping-target} ---
    :local manualIspList [:toarray ""]

    # --- Helper O(1) Fast-Path: Bersihkan kutip/backslash hanya jika ada ---
    :local cleanStr do={
        :local s [:tostr $val]
        :if ([:len $s] = 0) do={ :return "" }
        :if ([:typeof [:find $s "\""]] != "num" && [:typeof [:find $s "\\"]] != "num") do={
            :return $s
        }
        :local out ""
        :for i from=0 to=([:len $s] - 1) do={
            :local ch [:pick $s $i ($i + 1)]
            :if ($ch != "\"" && $ch != "\\") do={
                :set out ($out . $ch)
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

    # --- Helper: Probe 1 ISP (cepat, interval 200ms) ---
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

        :if ($ifRunning = true && $isActive = true) do={
            :if ($rtable != "main" && $rtable != "") do={
                :do {
                    :set results [/ping $target count=2 interval=200ms vrf=$rtable as-value]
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
                            :set results [/ping $target count=2 interval=200ms src-address=$srcIp as-value]
                        }
                    } on-error={}
                }
            } else={
                :do {
                    :set results [/ping $target count=2 interval=200ms as-value]
                } on-error={}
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
                        :if ([:len $msStr] > 0) do={ :set msPart [:tonum $msStr] }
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

            :if ($received = 0 && [:len $gwIp] > 0) do={
                :set effectiveTarget $gwIp
                :set results [:toarray ""]
                :set totalMs 0
                :do {
                    :set results [/ping $gwIp count=2 interval=200ms as-value]
                } on-error={}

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
                            :if ([:len $msStr] > 0) do={ :set msPart [:tonum $msStr] }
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

        :put ("ISP [" . $label . " / " . $iface . "] table=" . $rtable . " gw=" . $gwIp . " active=" . $isActive . " target=" . $effectiveTarget . " => " . $pingStatus . " (" . $latencyJson . "ms)")

        :return ("{\"label\":\"" . $label . "\",\"interface\":\"" . $iface . "\"" . $gwJson . ",\"ping_target\":\"" . $effectiveTarget . "\",\"latency_ms\":" . $latencyJson . ",\"status\":\"" . $pingStatus . "\"}")
    }

    # --- Helper ping local static host ---
    :local probeHost do={
        :local ip $1
        :local pingStatus "down"
        :local latencyJson "null"
        :local received 0
        :local totalMs 0
        :local results [:toarray ""]

        :do {
            :set results [/ping $ip count=2 interval=200ms as-value]
        } on-error={}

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
                    :if ([:len $msStr] > 0) do={ :set msPart [:tonum $msStr] }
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
            :set latencyJson [:tostr ($totalMs / $received)]
        }

        :return ("{\"ip_address\":\"" . $ip . "\",\"latency_ms\":" . $latencyJson . ",\"status\":\"" . $pingStatus . "\"}")
    }

    # --- 1. Kumpulkan IP terblokir & queue limit yang aktif ---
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

    :local appliedLimitsJson ""
    :local firstLim true
    :do {
        :foreach qId in=[/queue simple find comment~"^monitoring-mikrotik:" disabled=no] do={
            :local qComment [:tostr [/queue simple get $qId comment]]
            :if ([:len $qComment] > 20) do={
                :local qIp [:pick $qComment 20 [:len $qComment]]
                :local barPos [:find $qIp "|"]
                :if ([:typeof $barPos] = "num") do={
                    :set qIp [:pick $qIp 0 $barPos]
                }
                :local qMax [:tostr [/queue simple get $qId max-limit]]
                :if ([:len $qIp] > 0 && [:len $qMax] > 0) do={
                    :if (!$firstLim) do={ :set appliedLimitsJson ($appliedLimitsJson . ",") }
                    :set firstLim false
                    :set appliedLimitsJson ($appliedLimitsJson . "{\"ip\":\"" . $qIp . "\",\"max_limit\":\"" . $qMax . "\"}")
                }
            }
        }
    } on-error={}

    # --- 1b. Ping perangkat internal / IP statis (daftar monitoring_watch_hosts) ---
    :local hostsJson ""
    :local firstHost true
    :do {
        :foreach hAddrId in=[/ip firewall address-list find list="monitoring_watch_hosts" disabled=no] do={
            :local hIp [:tostr [/ip firewall address-list get $hAddrId address]]
            :if ([:len $hIp] > 0 && [:len $hostsJson] < 8000) do={
                :local hJson [$probeHost $hIp]
                :if (!$firstHost) do={ :set hostsJson ($hostsJson . ",") }
                :set firstHost false
                :set hostsJson ($hostsJson . $hJson)
            }
        }
    } on-error={}

    # --- 2. Deteksi & Probe Multi-ISP ---
    :local defRoutes [:toarray ""]
    :do {
        :set defRoutes [/ip route print detail as-value where dst-address="0.0.0.0/0" active]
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
            :if ([:len $detectedWanIface] = 0) do={ :set detectedWanIface $ifName }
            :local itemJson [$probeIsp label=$ifLabel iface=$ifName rtable=$rtable target=$target gwIp="" isActive=true]
            :if (!$firstIsp) do={ :set ispJson ($ispJson . ",") }
            :set firstIsp false
            :set ispJson ($ispJson . $itemJson)
        }
    } else={
        :local wanMembers [:toarray ""]
        :do {
            :set wanMembers [/interface list member print as-value where list="WAN"]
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

                            # Cocokkan jika interface ada di immediate-gw (termasuk ECMP dipisah koma)
                            :local matchPos [:find $rawGw ("%" . $ifName)]
                            :local isMatch false
                            :local rtGwIp ""

                            :if ([:typeof $matchPos] = "num") do={
                                :set isMatch true
                                :local startIdx 0
                                :local i ($matchPos - 1)
                                :while ($i >= 0) do={
                                    :local ch [:pick $rawGw $i ($i + 1)]
                                    :if ($ch = "," || $ch = " ") do={
                                        :set startIdx ($i + 1)
                                        :set i -1
                                    } else={
                                        :set i ($i - 1)
                                    }
                                }
                                :set rtGwIp [:pick $rawGw $startIdx $matchPos]
                            } else={
                                :if ($rawGw = $ifName) do={
                                    :set isMatch true
                                }
                            }

                            :if ($isMatch = true) do={
                                :local tbl [:tostr ($rt->"routing-table")]
                                :if ([:len $tbl] = 0) do={ :set tbl "main" }
                                :set matchedActive true
                                :if ([:len $rtGwIp] > 0) do={ :set matchedGw $rtGwIp }
                                :if ($tbl != "main" || $matchedTable = "main") do={
                                    :set matchedTable $tbl
                                }
                            }
                        }

                        # Jika tidak ketemu di active route, cek DHCP client gateway sebagai fallback
                        :if ([:len $matchedGw] = 0) do={
                            :do {
                                :local dhcpId [:pick [/ip dhcp-client find interface=$ifName disabled=no] 0]
                                :if ([:typeof $dhcpId] = "id") do={
                                    :set matchedGw [:tostr [/ip dhcp-client get $dhcpId gateway]]
                                }
                            } on-error={}
                        }

                        :if ([:len $detectedWanIface] = 0 && $matchedActive = true) do={ :set detectedWanIface $ifName }
                        :if ([:len $detectedWanIface] = 0) do={ :set detectedWanIface $ifName }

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
                :if ([:typeof $commaPos] = "num") do={ :set rawGw [:pick $rawGw 0 $commaPos] }

                :local ifName ""
                :local gwIp ""
                :local pctPos [:find $rawGw "%"]
                :if ([:typeof $pctPos] = "num") do={
                    :set gwIp [:pick $rawGw 0 $pctPos]
                    :set ifName [:pick $rawGw ($pctPos + 1) [:len $rawGw]]
                } else={
                    :if ([:len $rawGw] > 0) do={
                        :local ifCheck [/interface find name=$rawGw]
                        :if ([:len $ifCheck] > 0) do={ :set ifName $rawGw }
                    }
                }

                :if ([:len $ifName] > 0 && [:pick $ifName 0 1] != "*" && $ifName != "lo") do={
                    :if ([:typeof [:find $seenIfaces ("|" . $ifName . "|")]] != "num") do={
                        :set seenIfaces ($seenIfaces . $ifName . "|")
                        :local rtable [:tostr ($rt->"routing-table")]
                        :if ([:len $rtable] = 0) do={ :set rtable "main" }
                        :local isActive true

                        :if ([:len $detectedWanIface] = 0) do={ :set detectedWanIface $ifName }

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

    # --- 4. Monitoring Client DHCP Leases (ringan, tanpa scan tabel koneksi kecuali diaktifkan) ---
    :local clientsJson ""
    :local firstClient true

    :if ($monitorClients = true) do={
        :local connCountByIp [:toarray ""]
        :local connActsByIp [:toarray ""]

        :if ($monitorClientActivity = true && $cpuLoad < 50) do={
            :local allConns [:toarray ""]
            :do { :set allConns [/ip firewall connection find] } on-error={}
            :local totalConns [:len $allConns]

            :if ($totalConns > 0 && $totalConns < 2000) do={
                :local startIdx 0
                :if ($totalConns > 60) do={ :set startIdx ($totalConns - 60) }
                :local connIds [:pick $allConns $startIdx $totalConns]

                :local dnsMemo [:toarray ""]
                :local seenClientDst "|"
                :foreach cid in=$connIds do={
                    :do {
                        :local srcRaw [:tostr [/ip firewall connection get $cid src-address]]
                        :local dstRaw [:tostr [/ip firewall connection get $cid dst-address]]
                        :local proto [$cleanStr val=[/ip firewall connection get $cid protocol]]
                        :if ([:len $proto] = 0) do={ :set proto "tcp" }

                        :local srcIp $srcRaw
                        :local sCol [:find $srcRaw ":"]
                        :if ([:typeof $sCol] = "num") do={ :set srcIp [:pick $srcRaw 0 $sCol] }

                        :local dstIp $dstRaw
                        :local dstPort "null"
                        :local dCol [:find $dstRaw ":"]
                        :if ([:typeof $dCol] = "num") do={
                            :set dstIp [:pick $dstRaw 0 $dCol]
                            :local rawPort [:pick $dstRaw ($dCol + 1) [:len $dstRaw]]
                            :if ([:typeof [:tonum $rawPort]] = "num") do={ :set dstPort $rawPort }
                        }

                        :if ([:typeof [:find $srcIp "."]] = "num" && [:typeof [:find $dstIp "."]] = "num") do={
                            :local prevCnt 0
                            :if ([:typeof ($connCountByIp->$srcIp)] = "num") do={ :set prevCnt ($connCountByIp->$srcIp) }
                            :set ($connCountByIp->$srcIp) ($prevCnt + 1)

                            :local p3 [:pick $dstIp 0 3]
                            :local p4 [:pick $dstIp 0 4]
                            :local p8 [:pick $dstIp 0 8]
                            :if ($p3 != "10." && $p8 != "192.168." && $p8 != "169.254." && $p4 != "127." && $p4 != "224." && $p4 != "239." && $p4 != "255.") do={
                                :local pairKey ("|" . $srcIp . ">" . $dstIp . ":" . $dstPort . "|")
                                :if ([:typeof [:find $seenClientDst $pairKey]] != "num") do={
                                    :set seenClientDst ($seenClientDst . $srcIp . ">" . $dstIp . ":" . $dstPort . "|")

                                    :local domainName ""
                                    :if ([:typeof ($dnsMemo->$dstIp)] = "str") do={
                                        :set domainName ($dnsMemo->$dstIp)
                                    } else={
                                        :do {
                                            :local dnsId [:pick [/ip dns cache all find where data=$dstIp type="A"] 0]
                                            :if ([:typeof $dnsId] = "id") do={
                                                :set domainName [$cleanStr val=[/ip dns cache all get $dnsId name]]
                                            }
                                        } on-error={}
                                        :if ([:len $domainName] = 0) do={
                                            :do {
                                                :local dnsId2 [:pick [/ip dns cache find where data=$dstIp type="A"] 0]
                                                :if ([:typeof $dnsId2] = "id") do={
                                                    :set domainName [$cleanStr val=[/ip dns cache get $dnsId2 name]]
                                                }
                                            } on-error={}
                                        }
                                        :set ($dnsMemo->$dstIp) $domainName
                                    }

                                    :local curJson ""
                                    :if ([:typeof ($connActsByIp->$srcIp)] = "str") do={ :set curJson ($connActsByIp->$srcIp) }
                                    :local entry ("{\"domain\":\"" . $domainName . "\",\"dst_address\":\"" . $dstIp . "\",\"dst_port\":" . $dstPort . ",\"protocol\":\"" . $proto . "\"}")
                                    :if ([:len $curJson] = 0) do={
                                        :set ($connActsByIp->$srcIp) $entry
                                    } else={
                                        :if ([:len $curJson] < 700) do={ :set ($connActsByIp->$srcIp) ($curJson . "," . $entry) }
                                    }
                                }
                            }
                        }
                    } on-error={}
                }
            }
        }

        :local leases [:toarray ""]
        :do {
            :set leases [/ip dhcp-server lease print as-value where disabled=no status="bound"]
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
                    :if ([:typeof ($connCountByIp->$cIp)] = "num") do={ :set activeConns ($connCountByIp->$cIp) }
                    :local actsJson ""
                    :if ([:typeof ($connActsByIp->$cIp)] = "str") do={ :set actsJson ($connActsByIp->$cIp) }

                    :if (!$firstClient) do={ :set clientsJson ($clientsJson . ",") }
                    :set firstClient false
                    :set clientsJson ($clientsJson . "{\"ip_address\":\"" . $cIp . "\",\"mac_address\":\"" . $cMac . "\",\"hostname\":\"" . $cHost . "\",\"comment\":\"" . $cComment . "\",\"dhcp_server\":\"" . $cServer . "\",\"status\":\"" . $cStatus . "\",\"expires_after\":\"" . $cExpires . "\",\"active_connections\":" . $activeConns . ",\"activities\":[" . $actsJson . "]}")
                }
            }
        }
    }

    # --- 5. Kirim ke Server (1x HTTPS fetch) & Sync Blokir, Watch Hosts & Simple Queue ---
    :local payload ("{\"board_name\":\"" . $boardName . "\",\"ros_version\":\"" . $rosVersion . "\",\"serial_number\":\"" . $serialNumber . "\",\"uptime\":\"" . $uptime . "\",\"cpu_load\":" . $cpuLoad . ",\"free_memory\":" . $freeMem . ",\"total_memory\":" . $totalMem . ",\"wan_rx_bps\":" . $wanRxBps . ",\"wan_tx_bps\":" . $wanTxBps . ",\"applied_blocked_ips\":[" . $appliedBlockedJson . "],\"applied_limits\":[" . $appliedLimitsJson . "],\"isps\":[" . $ispJson . "],\"hosts\":[" . $hostsJson . "],\"clients\":[" . $clientsJson . "]}")

    :do {
        :local fetchRes [/tool fetch url=$apiUrl http-method=post http-header-field=("Content-Type: application/json,X-API-Token: " . $apiToken) http-data=$payload as-value output=user]
        :local respData [:tostr ($fetchRes->"data")]
        :put ("monitoring-mikrotik: " . ($fetchRes->"status") . " (" . [:len $respData] . " bytes)")
        :if ([:len $respData] > 0) do={
            :do {
                :local parsed [:deserialize from=json value=$respData]

                # Sync daftar IP blokir firewall
                :local desiredBlocked ($parsed->"blocked_ips")
                :if ([:typeof $desiredBlocked] != "array") do={
                    :set desiredBlocked [:toarray ""]
                }

                :foreach addrId in=[/ip firewall address-list find list="monitoring_blocked"] do={
                    :local curIp [:tostr [/ip firewall address-list get $addrId address]]
                    :local keep false
                    :foreach dIp in=$desiredBlocked do={
                        :if ([:tostr $dIp] = $curIp) do={ :set keep true }
                    }
                    :if ($keep = false) do={
                        /ip firewall address-list remove $addrId
                    }
                }

                :foreach dIp in=$desiredBlocked do={
                    :local bIp [:tostr $dIp]
                    :if ([:len $bIp] > 0) do={
                        :if ([:len [/ip firewall address-list find list="monitoring_blocked" address=$bIp]] = 0) do={
                            /ip firewall address-list add list="monitoring_blocked" address=$bIp comment="Blocked via monitoring-mikrotik"
                        }
                        /ip firewall connection remove [find src-address~("^" . $bIp . ":")]
                    }
                }

                # Sync daftar IP statis (watch_hosts)
                :local desiredWatch ($parsed->"watch_hosts")
                :if ([:typeof $desiredWatch] != "array") do={
                    :set desiredWatch [:toarray ""]
                }

                :foreach hAddrId in=[/ip firewall address-list find list="monitoring_watch_hosts"] do={
                    :local curHostIp [:tostr [/ip firewall address-list get $hAddrId address]]
                    :local keepHost false
                    :foreach wIp in=$desiredWatch do={
                        :if ([:tostr $wIp] = $curHostIp) do={ :set keepHost true }
                    }
                    :if ($keepHost = false) do={
                        /ip firewall address-list remove $hAddrId
                    }
                }

                :foreach wIp in=$desiredWatch do={
                    :local sIp [:tostr $wIp]
                    :if ([:len $sIp] > 0) do={
                        :if ([:len [/ip firewall address-list find list="monitoring_watch_hosts" address=$sIp]] = 0) do={
                            /ip firewall address-list add list="monitoring_watch_hosts" address=$sIp comment="Static host via monitoring-mikrotik"
                        }
                    }
                }

                # Sync Simple Queue bandwidth limits
                :local desiredLimits ($parsed->"client_limits")
                :if ([:typeof $desiredLimits] != "array") do={
                    :set desiredLimits [:toarray ""]
                }

                :foreach qId in=[/queue simple find comment~"^monitoring-mikrotik:"] do={
                    :local qComment [:tostr [/queue simple get $qId comment]]
                    :local qIp ""
                    :if ([:len $qComment] > 20) do={
                        :set qIp [:pick $qComment 20 [:len $qComment]]
                        :local barPos [:find $qIp "|"]
                        :if ([:typeof $barPos] = "num") do={
                            :set qIp [:pick $qIp 0 $barPos]
                        }
                    }
                    :local keepLim false
                    :foreach lim in=$desiredLimits do={
                        :if ([:tostr ($lim->"ip")] = $qIp) do={ :set keepLim true }
                    }
                    :if ($keepLim = false) do={
                        /queue simple remove $qId
                    }
                }

                :foreach lim in=$desiredLimits do={
                    :local lIp [:tostr ($lim->"ip")]
                    :local lMax [:tostr ($lim->"max_limit")]
                    :local lTag ("monitoring-mikrotik:" . $lIp . "|" . $lMax)
                    :if ([:len $lIp] > 0 && [:len $lMax] > 0) do={
                        :local existingQ [/queue simple find name=("mm-limit-" . $lIp)]
                        :if ([:len $existingQ] = 0) do={
                            /queue simple add name=("mm-limit-" . $lIp) target=($lIp . "/32") max-limit=$lMax comment=$lTag
                        } else={
                            :local firstQId ($existingQ->0)
                            :local curTag [:tostr [/queue simple get $firstQId comment]]
                            :if ($curTag != $lTag) do={
                                /queue simple set $firstQId target=($lIp . "/32") max-limit=$lMax comment=$lTag disabled=no
                            }
                        }
                    }
                }
            } on-error={}
        }
    } on-error={
        :put "monitoring-mikrotik ERROR: gagal mengirim data ke server (cek koneksi / token / migrasi server)"
        :log warning "monitoring-mikrotik: gagal mengirim metrik ke server"
    }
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
