<?php
namespace tests\_support;

use Yii;
use yii\base\InvalidConfigException;

trait ApiHelper
{
    protected $authToken;

    /**
     * Set bearer token for authenticated requests
     */
    public function setAuthToken(string $token)
    {
        $this->authToken = $token;
    }

    /**
     * Send GET request
     */
    protected function apiGet(string $url, array $params = [])
    {
        return $this->apiRequest('GET', $url, $params);
    }

    /**
     * Send POST request
     */
    protected function apiPost(string $url, array $data = [])
    {
        return $this->apiRequest('POST', $url, $data);
    }

    /**
     * Send PATCH request
     */
    protected function apiPatch(string $url, array $data = [])
    {
        return $this->apiRequest('PATCH', $url, $data);
    }

    /**
     * Send DELETE request
     */
    protected function apiDelete(string $url, array $data = [])
    {
        return $this->apiRequest('DELETE', $url, $data);
    }

    /**
     * Internal method to send HTTP request via Yii2 test client
     */
    protected function apiRequest(string $method, string $url, array $data = [])
    {
        $headers = [];
        if ($this->authToken) {
            $headers['Authorization'] = 'Bearer ' . $this->authToken;
        }

        $client = new \yii\console\Request();

        $response = Yii::$app->runAction(trim($url, '/'), $data);

        return $response;
    }
}
