<?php
class PaymentAPIClient {
    private $api_key = "cleanpad-api-key-001";
    private $api_secret = "cleanpad-secret-2025-12-06";
    private $api_url = "https://kiam.kr/api/v1";

    public function initialize($data) {
        return $this->request("initialize", "POST", $data);
    }

    public function process($session_id, $method) {
        return $this->request("process", "POST", [
            "session_id" => $session_id,
            "payment_method" => $method
        ]);
    }

    public function status($session_id) {
        return $this->request("status", "GET", ["session_id" => $session_id]);
    }

    public function verify($session_id) {
        return $this->request("verify", "POST", ["session_id" => $session_id]);
    }

    public function cancel($session_id) {
        return $this->request("cancel", "POST", ["session_id" => $session_id]);
    }

    private function request($ep, $method, $data) {
        $ts = time();
        $sig = hash_hmac("sha256", $this->api_key . $ts, $this->api_secret);
        $url = "{$this->api_url}/{$ep}";
        
        if ($method === "GET" && !empty($data)) {
            $url .= "?" . http_build_query($data);
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "X-API-Key: {$this->api_key}",
            "X-Signature: {$sig}",
            "X-Timestamp: {$ts}"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        
        if ($method !== "GET") {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        return $err ? ["error" => $err] : json_decode($res, 1);
    }
}

header("Content-Type: application/json");
$client = new PaymentAPIClient();
echo json_encode(["status" => "ok", "version" => "1.0"]);
?>
