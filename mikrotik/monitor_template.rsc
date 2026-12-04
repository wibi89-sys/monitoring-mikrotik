# ==============================================================================
# MikroTik RouterOS v7.18+ Monitoring Ingest Script
# Paste ke Winbox -> New Terminal (sesuaikan interface WAN & daftar ISP)
# ==============================================================================

/system script remove [find name="monitoring-mikrotik-ingest"]
/system script add name="monitoring-mikrotik-ingest" policy=read,write,test,policy source={
    # --- Konfigurasi Server & Token ---
    :local apiUrl "https://DOMAIN_HOSTING/api/ingest"
    :local apiToken "YOUR_ROUTER_API_TOKEN"

    # --- Interface WAN utama untuk monitor traffic ---
    :local wanIface "ether1"

    # --- Daftar Multi-ISP: {label; interface; vrf-atau-table; ping-target} ---
    # Catatan RouterOS v7:
    # - Gunakan "main" untuk jalur internet utama (default routing table).
    # - Untuk ISP tambahan, isi nama VRF (jika pakai /ip vrf) atau nama routing-table
    #   (script akan otomatis mencoba vrf= lalu fallback ke src-address interface).
    # - Hapus baris ISP yang tidak dipakai agar tidak terbaca DOWN.
    :local ispList {
        {"ISP-1"; "ether1"; "main"; "8.8.8.8"};
        {"ISP-2"; "ether2"; "to-isp2"; "1.1.1.1"};
        {"ISP-3"; "ether3"; "to-isp3"; "9.9.9.9"}
    }

    # --- Ambil Resource Sistem ---
    :local res [/system resource get]
    :local boardName ($res->"board-name")
    :local rosVersion ($res->"version")
    :local uptime [:tostr ($res->"uptime")]
    :local cpuLoad ($res->"cpu-load")
    :local freeMem ($res->"free-memory")
    :local totalMem ($res->"total-memory")

    # --- Ambil Serial Number (aman untuk CHR/x86) ---
    :local serialNumber "N/A"
    :do {
        :set serialNumber [/system routerboard get serial-number]
    } on-error={
        :set serialNumber "N/A"
    }

    # --- Ambil Traffic WAN (bps) ---
    :local wanRxBps 0
    :local wanTxBps 0
    :do {
        :local traffic [/interface monitor-traffic $wanIface once as-value]
        :set wanRxBps ($traffic->"rx-bits-per-second")
        :set wanTxBps ($traffic->"tx-bits-per-second")
    } on-error={}

    # --- Helper Ping Multi-ISP (kompatibel RouterOS v7.18+) ---
    :local ispJson ""
    :local firstIsp true

    :foreach isp in=$ispList do={
        :local label ($isp->0)
        :local iface ($isp->1)
        :local rtable ($isp->2)
        :local target ($isp->3)

        :local received 0
        :local totalMs 0
        :local pingStatus "down"
        :local latencyJson "null"
        :local results ({})

        :if ($rtable = "main" || $rtable = "") do={
            :do {
                :set results [/ping $target count=3 as-value]
            } on-error={}
        } else={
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

        :if (!$firstIsp) do={
            :set ispJson ($ispJson . ",")
        }
        :set firstIsp false

        :set ispJson ($ispJson . "{\"label\":\"" . $label . "\",\"interface\":\"" . $iface . "\",\"ping_target\":\"" . $target . "\",\"latency_ms\":" . $latencyJson . ",\"status\":\"" . $pingStatus . "\"}")
    }

    # --- Susun JSON Payload ---
    :local payload ("{\"board_name\":\"" . $boardName . "\",\"ros_version\":\"" . $rosVersion . "\",\"serial_number\":\"" . $serialNumber . "\",\"uptime\":\"" . $uptime . "\",\"cpu_load\":" . $cpuLoad . ",\"free_memory\":" . $freeMem . ",\"total_memory\":" . $totalMem . ",\"wan_rx_bps\":" . $wanRxBps . ",\"wan_tx_bps\":" . $wanTxBps . ",\"isps\":[" . $ispJson . "]}")

    # --- Kirim ke API Laravel ---
    :do {
        /tool fetch url=$apiUrl http-method=post http-header-field=("Content-Type: application/json,X-API-Token: " . $apiToken) http-data=$payload output=none
    } on-error={
        :log warning "monitoring-mikrotik: gagal mengirim metrik ke server"
    }
}

# --- Scheduler tiap 1 menit ---
/system scheduler remove [find name="monitoring-mikrotik-scheduler"]
/system scheduler add name="monitoring-mikrotik-scheduler" interval=1m start-time=startup on-event="/system script run monitoring-mikrotik-ingest" policy=read,write,test,policy

# --- Jalankan sekali langsung untuk uji coba ---
/system script run monitoring-mikrotik-ingest
