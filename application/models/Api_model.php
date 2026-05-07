<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Api_model extends CI_Model
{
    private $keys_table = 'api_keys';
    private $logs_table = 'api_logs';

    /*
    |--------------------------------------------------------------------------
    | Get API Keys for Developer Dashboard
    |--------------------------------------------------------------------------
    | The raw API key is never stored and never selected.
    | Only the safe key_prefix is displayed after generation.
    */
    public function get_user_keys($user_id)
    {
        $user_id = (int) $user_id;

        if ($user_id <= 0) {
            return [];
        }

        return $this->db
            ->select('
                id,
                user_id,
                client_name,
                client_type,
                key_prefix,
                status,
                permissions,
                created_at,
                last_used_at,
                expires_at,
                revoked_at
            ')
            ->where('user_id', $user_id)
            ->order_by('created_at', 'DESC')
            ->get($this->keys_table)
            ->result();
    }

    /*
    |--------------------------------------------------------------------------
    | Generate API Key
    |--------------------------------------------------------------------------
    | The raw key is returned once only so the developer can copy it.
    | The database stores only key_hash and key_prefix.
    */
    public function generate_key($user_id, $client_type = 'ar_app', $client_name = null)
    {
        $user_id = (int) $user_id;

        if ($user_id <= 0) {
            return false;
        }

        $client_type = trim((string) $client_type);
        $allowed_types = ['ar_app', 'analytics_dashboard', 'general'];

        if (!in_array($client_type, $allowed_types, true)) {
            $client_type = 'ar_app';
        }

        $client_name = trim((string) $client_name);

        if ($client_name === '') {
            $client_name = $this->get_client_name_for_type($client_type);
        }

        $permissions = $this->get_permissions_for_client_type($client_type);

        try {
            $api_key = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            log_message('error', 'API key generation failed: ' . $e->getMessage());
            return false;
        }

        $key_hash = hash('sha256', $api_key);
        $key_prefix = substr($api_key, 0, 12);

        /*
         * IMPORTANT:
         * Do not add 'api_key' here.
         * The api_key column was removed from the database for security.
         */
        $data = [
            'user_id'     => $user_id,
            'client_name' => $client_name,
            'client_type' => $client_type,
            'key_hash'    => $key_hash,
            'key_prefix'  => $key_prefix,
            'status'      => 'active',
            'permissions' => json_encode($permissions),
            'created_at'  => date('Y-m-d H:i:s'),
            'last_used_at'=> null,
            'expires_at'  => null,
            'revoked_at'  => null
        ];

        $inserted = $this->db->insert($this->keys_table, $data);

        if (!$inserted) {
            log_message('error', 'Failed to insert API key: ' . json_encode($this->db->error()));
            return false;
        }

        /*
         * Returning api_key here is correct.
         * This does not save it into the database.
         * It only lets the controller show it once.
         */
        return [
            'id'          => $this->db->insert_id(),
            'api_key'     => $api_key,
            'key_prefix'  => $key_prefix,
            'client_name' => $client_name,
            'client_type' => $client_type,
            'permissions' => $permissions
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Permissions by Client Type
    |--------------------------------------------------------------------------
    */
    private function get_permissions_for_client_type($client_type)
    {
        switch ($client_type) {
            case 'analytics_dashboard':
                return ['read:alumni', 'read:analytics'];

            case 'general':
                return ['read:alumni_of_day', 'read:alumni', 'read:analytics'];

            case 'ar_app':
            default:
                return ['read:alumni_of_day'];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Default Client Name
    |--------------------------------------------------------------------------
    */
    private function get_client_name_for_type($client_type)
    {
        switch ($client_type) {
            case 'analytics_dashboard':
                return 'University Analytics Dashboard';

            case 'general':
                return 'General API Client';

            case 'ar_app':
            default:
                return 'Mobile AR App';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke API Key
    |--------------------------------------------------------------------------
    */
    public function revoke_key($key_id, $user_id)
    {
        $key_id = (int) $key_id;
        $user_id = (int) $user_id;

        if ($key_id <= 0 || $user_id <= 0) {
            return false;
        }

        return $this->db
            ->where('id', $key_id)
            ->where('user_id', $user_id)
            ->update($this->keys_table, [
                'status'     => 'revoked',
                'revoked_at' => date('Y-m-d H:i:s')
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Get Usage Logs for Developer Dashboard
    |--------------------------------------------------------------------------
    */
    public function get_usage_logs($user_id)
    {
        $user_id = (int) $user_id;

        if ($user_id <= 0) {
            return [];
        }

        $this->db->select('
            api_logs.id,
            api_logs.api_key_id,
            api_logs.endpoint,
            api_logs.method,
            api_logs.status_code,
            api_logs.ip_address,
            api_logs.user_agent,
            api_logs.accessed_at,
            api_keys.key_prefix,
            api_keys.client_name,
            api_keys.client_type,
            api_keys.permissions,
            api_keys.status AS key_status
        ');

        $this->db->from($this->logs_table);
        $this->db->join($this->keys_table, 'api_keys.id = api_logs.api_key_id');
        $this->db->where('api_keys.user_id', $user_id);
        $this->db->order_by('api_logs.accessed_at', 'DESC');
        $this->db->limit(100);

        return $this->db->get()->result();
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Bearer Token
    |--------------------------------------------------------------------------
    | The incoming raw token is hashed and compared with key_hash.
    */
    public function is_valid_key($api_key)
    {
        $api_key = trim((string) $api_key);

        if ($api_key === '') {
            return false;
        }

        $key_hash = hash('sha256', $api_key);

        $record = $this->db
            ->where('key_hash', $key_hash)
            ->where('status', 'active')
            ->limit(1)
            ->get($this->keys_table)
            ->row();

        if (!$record) {
            return false;
        }

        if (!empty($record->expires_at)) {
            $expires_at = strtotime($record->expires_at);

            if ($expires_at !== false && $expires_at < time()) {
                return false;
            }
        }

        $this->db
            ->where('id', (int) $record->id)
            ->update($this->keys_table, [
                'last_used_at' => date('Y-m-d H:i:s')
            ]);

        return $record;
    }

    /*
    |--------------------------------------------------------------------------
    | Permission Check
    |--------------------------------------------------------------------------
    */
    public function key_has_permission($key_record, $required_permission)
    {
        if (!$key_record || empty($required_permission)) {
            return false;
        }

        $permissions = [];

        if (!empty($key_record->permissions)) {
            $decoded = json_decode($key_record->permissions, true);

            if (is_array($decoded)) {
                $permissions = $decoded;
            }
        }

        return in_array($required_permission, $permissions, true);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Key and Permission Together
    |--------------------------------------------------------------------------
    */
    public function require_permission($api_key, $required_permission)
    {
        $record = $this->is_valid_key($api_key);

        if (!$record) {
            return false;
        }

        if (!$this->key_has_permission($record, $required_permission)) {
            return false;
        }

        return $record;
    }

    /*
    |--------------------------------------------------------------------------
    | Log API Request
    |--------------------------------------------------------------------------
    */
    public function log_request($key_id, $endpoint, $ip_address = null, $method = 'GET', $status_code = 200, $user_agent = null)
    {
        $key_id = (int) $key_id;

        if ($key_id <= 0) {
            return false;
        }

        if ($ip_address === null || trim((string) $ip_address) === '') {
            $ip_address = $this->input->ip_address();
        }

        if ($user_agent === null) {
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        }

        return $this->db->insert($this->logs_table, [
            'api_key_id'  => $key_id,
            'endpoint'    => (string) $endpoint,
            'method'      => strtoupper((string) $method),
            'status_code' => (int) $status_code,
            'ip_address'  => (string) $ip_address,
            'user_agent'  => (string) $user_agent,
            'accessed_at' => date('Y-m-d H:i:s')
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Alias for Newer API Controller Code
    |--------------------------------------------------------------------------
    */
    public function log_usage($api_key_id, $endpoint, $method = 'GET', $status_code = 200)
    {
        return $this->log_request(
            $api_key_id,
            $endpoint,
            $this->input->ip_address(),
            $method,
            $status_code,
            isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Count Recent Requests by IP
    |--------------------------------------------------------------------------
    */
    public function count_recent_requests_by_ip($ip_address, $minutes = 60)
    {
        $ip_address = trim((string) $ip_address);
        $minutes = (int) $minutes;

        if ($ip_address === '') {
            return 0;
        }

        if ($minutes <= 0) {
            $minutes = 60;
        }

        return $this->db
            ->where('ip_address', $ip_address)
            ->where('accessed_at >=', date('Y-m-d H:i:s', strtotime("-{$minutes} minutes")))
            ->count_all_results($this->logs_table);
    }

    /*
    |--------------------------------------------------------------------------
    | Count Active API Keys
    |--------------------------------------------------------------------------
    */
    public function count_active_keys($user_id)
    {
        $user_id = (int) $user_id;

        if ($user_id <= 0) {
            return 0;
        }

        return $this->db
            ->where('user_id', $user_id)
            ->where('status', 'active')
            ->count_all_results($this->keys_table);
    }

    /*
    |--------------------------------------------------------------------------
    | Get One Key by ID
    |--------------------------------------------------------------------------
    */
    public function get_key_by_id($key_id, $user_id)
    {
        $key_id = (int) $key_id;
        $user_id = (int) $user_id;

        if ($key_id <= 0 || $user_id <= 0) {
            return null;
        }

        return $this->db
            ->select('
                id,
                user_id,
                client_name,
                client_type,
                key_prefix,
                status,
                permissions,
                created_at,
                last_used_at,
                expires_at,
                revoked_at
            ')
            ->where('id', $key_id)
            ->where('user_id', $user_id)
            ->limit(1)
            ->get($this->keys_table)
            ->row();
    }
}