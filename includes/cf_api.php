<?php
class CloudflareAPI {
    private $api_token;
    private $base_url = 'https://api.cloudflare.com/client/v4/';

    public function __construct($api_token) {
        $this->api_token = $api_token;
    }

    private function request($method, $endpoint, $data = []) {
        $ch = curl_init();
        $url = $this->base_url . $endpoint;

        $headers = [
            'Authorization: Bearer ' . $this->api_token,
            'Content-Type: application/json'
        ];

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        switch (strtoupper($method)) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
            case 'GET':
                 if (!empty($data)) {
                    $url .= '?' . http_build_query($data);
                }
                break;
        }

        curl_setopt($ch, CURLOPT_URL, $url);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("cURL Error: " . $error);
        }

        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);

        if ($http_code >= 400 || (isset($result['success']) && !$result['success'])) {
            $error_message = 'Cloudflare API Error: ';
            if (isset($result['errors'][0]['message'])) {
                $error_message .= $result['errors'][0]['message'];
            } elseif(isset($result['error'])) {
                 $error_message .= $result['error'];
            } else {
                $error_message .= 'Unknown error with HTTP status ' . $http_code;
            }
            throw new Exception($error_message);
        }

        return $result;
    }

    public function verifyToken($zone_id) {
        $endpoint = "zones/{$zone_id}";
        return $this->request('GET', $endpoint);
    }

    public function createDnsRecord($zone_id, $type, $name, $content, $proxied = false, $ttl = 1) {
        $endpoint = "zones/{$zone_id}/dns_records";
        $data = [
            'type' => strtoupper($type),
            'name' => $name,
            'content' => $content,
            'ttl' => $ttl, // 1 for auto
            'proxied' => (bool)$proxied
        ];
        return $this->request('POST', $endpoint, $data);
    }

    public function listDnsRecords($zone_id, $params = []) {
        $endpoint = "zones/{$zone_id}/dns_records";
        return $this->request('GET', $endpoint, $params);
    }

    public function updateDnsRecord($zone_id, $record_id, $data) {
        $endpoint = "zones/{$zone_id}/dns_records/{$record_id}";
        return $this->request('PUT', $endpoint, $data);
    }

    public function deleteDnsRecord($zone_id, $record_id) {
        $endpoint = "zones/{$zone_id}/dns_records/{$record_id}";
        return $this->request('DELETE', $endpoint);
    }
}
?>