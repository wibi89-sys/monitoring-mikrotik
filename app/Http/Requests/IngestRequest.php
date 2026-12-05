<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IngestRequest extends FormRequest
{
    /**
     * Determine if the router is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'board_name' => ['nullable', 'string', 'max:255'],
            'ros_version' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'uptime' => ['required', 'string', 'max:100'],
            'cpu_load' => ['required', 'integer', 'min:0', 'max:100'],
            'free_memory' => ['required', 'integer', 'min:0'],
            'total_memory' => ['required', 'integer', 'min:0'],
            'wan_rx_bps' => ['required', 'integer', 'min:0'],
            'wan_tx_bps' => ['required', 'integer', 'min:0'],
            'isps' => ['nullable', 'array'],
            'isps.*.label' => ['required', 'string', 'max:100'],
            'isps.*.interface' => ['required', 'string', 'max:100'],
            'isps.*.gateway_ip' => ['nullable', 'string', 'max:45'],
            'isps.*.ping_target' => ['required', 'string', 'max:255'],
            'isps.*.latency_ms' => ['nullable', 'integer', 'min:0'],
            'isps.*.status' => ['required', 'in:up,down'],
            'applied_blocked_ips' => ['nullable', 'array'],
            'applied_blocked_ips.*' => ['string', 'max:45'],
            'applied_limits' => ['nullable', 'array'],
            'applied_limits.*.ip' => ['required', 'string', 'max:45'],
            'applied_limits.*.max_limit' => ['required', 'string', 'max:32'],
            'hosts' => ['nullable', 'array'],
            'hosts.*.ip_address' => ['required', 'string', 'max:45'],
            'hosts.*.latency_ms' => ['nullable', 'integer', 'min:0'],
            'hosts.*.status' => ['required', 'in:up,down'],
            'clients' => ['nullable', 'array'],
            'clients.*.ip_address' => ['required', 'string', 'max:45'],
            'clients.*.mac_address' => ['required', 'string', 'max:32'],
            'clients.*.hostname' => ['nullable', 'string', 'max:255'],
            'clients.*.comment' => ['nullable', 'string', 'max:255'],
            'clients.*.dhcp_server' => ['nullable', 'string', 'max:100'],
            'clients.*.status' => ['required', 'string', 'max:32'],
            'clients.*.expires_after' => ['nullable', 'string', 'max:64'],
            'clients.*.active_connections' => ['nullable', 'integer', 'min:0'],
            'clients.*.activities' => ['nullable', 'array'],
            'clients.*.activities.*.domain' => ['nullable', 'string', 'max:255'],
            'clients.*.activities.*.dst_address' => ['required', 'string', 'max:45'],
            'clients.*.activities.*.dst_port' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'clients.*.activities.*.protocol' => ['nullable', 'string', 'max:16'],
        ];
    }
}
