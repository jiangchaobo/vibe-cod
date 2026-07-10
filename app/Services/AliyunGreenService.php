<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\RequestException;

class AliyunGreenService
{
    private string $accessKeyId;
    private string $accessKeySecret;
    private string $endpoint;
    private string $version;
    private string $regionId;
    private int $connectTimeout;
    private int $readTimeout;

    public function __construct()
    {
        $config = config('image-audit.aliyun');

        $this->accessKeyId     = $config['access_key_id'];
        $this->accessKeySecret = $config['access_key_secret'];
        $this->endpoint        = $config['endpoint'];
        $this->version         = $config['version'];
        $this->regionId        = $config['region_id'];
        $this->connectTimeout  = $config['connect_timeout'];
        $this->readTimeout     = $config['read_timeout'];
    }

    /**
     * 图片同步审核（单张图片）
     *
     * @param string $imageUrl  图片URL 或 Base64数据
     * @param array  $scenes    审核场景，如 ['porn', 'terrorism', 'ad']
     * @param string $dataId    业务数据ID
     * @param array  $extras    额外参数
     * @return array
     */
    public function imageSyncScan(string $imageUrl, array $scenes = ['porn'], string $dataId = '', array $extras = []): array
    {
        // 构建任务
        $tasks = [
            [
                'dataId' => $dataId ?: uniqid('img_', true),
                'url'    => $imageUrl,
            ],
        ];

        return $this->request('ImageSyncScan', [
            'scenes' => $scenes,
            'tasks'  => $tasks,
            'extras' => $extras,
        ]);
    }

    /**
     * 图片异步审核（支持批量，最多100张）
     *
     * @param array  $imageUrls 图片URL数组
     * @param array  $scenes    审核场景
     * @param string $callbackUrl 回调地址
     * @param string $seed      回调seed
     * @param array  $extras   额外参数
     * @return array
     */
    public function imageAsyncScan(array $imageUrls, array $scenes = ['porn'], string $callbackUrl = '', string $seed = '', array $extras = []): array
    {
        if (count($imageUrls) > 100) {
            throw new \InvalidArgumentException('异步审核最多支持100张图片');
        }

        $tasks = [];
        foreach ($imageUrls as $i => $url) {
            $tasks[] = [
                'dataId' => ($extras['data_ids'][$i] ?? null) ?: uniqid('img_', true),
                'url'    => $url,
            ];
        }

        $params = [
            'scenes' => $scenes,
            'tasks'  => $tasks,
        ];

        if ($callbackUrl) {
            $params['callback'] = $callbackUrl;
            $params['seed']     = $seed ?: uniqid();
        }

        if ($extras) {
            $params['extras'] = $extras;
        }

        return $this->request('ImageAsyncScan', $params);
    }

    /**
     * 查询异步审核结果
     *
     * @param array $taskIds 阿里云返回的 taskId 数组
     * @return array
     */
    public function imageAsyncScanResults(array $taskIds): array
    {
        return $this->request('ImageAsyncScanResults', [
            'taskIds' => $taskIds,
        ]);
    }

    /**
     * 文本反垃圾检测
     *
     * @param string $content  文本内容
     * @param string $dataId   业务数据ID
     * @return array
     */
    public function textScan(string $content, string $dataId = ''): array
    {
        $tasks = [
            [
                'dataId'  => $dataId ?: uniqid('txt_', true),
                'content' => $content,
            ],
        ];

        return $this->request('TextScan', [
            'scenes' => ['antispam'],
            'tasks'  => $tasks,
        ]);
    }

    /**
     * 发送请求到阿里云内容安全API
     */
    private function request(string $action, array $params): array
    {
        try {
            $body = $this->buildRequestBody($action, $params);

            $response = Http::timeout($this->connectTimeout + $this->readTimeout)
                ->withHeaders([
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->post("https://{$this->endpoint}", $body);

            if (!$response->successful()) {
                Log::error("阿里云内容审核 HTTP 错误", [
                    'action'   => $action,
                    'status'   => $response->status(),
                    'body'     => $response->body(),
                ]);
                throw new \RuntimeException("阿里云API请求失败，HTTP状态码: {$response->status()}");
            }

            $result = $response->json();

            if (($result['code'] ?? 0) !== 200) {
                Log::error("阿里云内容审核业务错误", [
                    'action' => $action,
                    'code'   => $result['code'] ?? 'unknown',
                    'msg'    => $result['msg'] ?? '未知错误',
                ]);
                throw new \RuntimeException(
                    "阿里云审核失败: " . ($result['msg'] ?? '未知错误') . " (code: " . ($result['code'] ?? 'N/A') . ")"
                );
            }

            Log::info("阿里云内容审核请求成功", [
                'action' => $action,
                'data'   => $result['data'] ?? [],
            ]);

            return $result['data'] ?? [];

        } catch (RequestException $e) {
            Log::error("阿里云内容审核网络异常", [
                'action'  => $action,
                'message' => $e->getMessage(),
            ]);
            throw new \RuntimeException("阿里云API网络请求异常: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * 构建请求体（包含签名）
     */
    private function buildRequestBody(string $action, array $params): string
    {
        $body = json_encode($params, JSON_UNESCAPED_UNICODE);

        // 生成签名所需参数
        $method  = 'POST';
        $headers = [
            'accept'        => 'application/json',
            'content-type'  => 'application/json',
            'content-md5'   => base64_encode(md5($body, true)),
            'date'          => gmdate('D, d M Y H:i:s \G\M\T'),
            'x-acs-version' => $this->version,
            'x-acs-signature-nonce' => uniqid(),
            'x-acs-signature-method' => 'HMAC-SHA1',
            'x-acs-signature-version'=> '1.0',
        ];

        // 构建签名字符串
        $signature = $this->sign($method, $headers, $action);

        // 添加签名到请求头
        $headers['Authorization'] = "acs {$this->accessKeyId}:{$signature}";

        return $body;
    }

    /**
     * 阿里云签名算法
     */
    private function sign(string $method, array &$headers, string $action): string
    {
        // 待签名的 headers
        $signedHeaders = [
            'accept',
            'content-md5',
            'content-type',
            'date',
        ];

        // 构建 CanonicalizedHeaders
        $canonicalizedHeaders = '';
        ksort($headers);
        foreach ($headers as $key => $value) {
            $lowerKey = strtolower($key);
            if (str_starts_with($lowerKey, 'x-acs-')) {
                $canonicalizedHeaders .= "{$lowerKey}:{$value}\n";
            }
        }

        // CanonicalizedResource
        $canonicalizedResource = "/{$action}";

        // 构建 StringToSign
        $stringToSign = $method . "\n"
            . $headers['accept'] . "\n"
            . $headers['content-md5'] . "\n"
            . $headers['content-type'] . "\n"
            . $headers['date'] . "\n"
            . $canonicalizedHeaders
            . $canonicalizedResource;

        return base64_encode(
            hash_hmac('sha1', $stringToSign, $this->accessKeySecret, true)
        );
    }

    /**
     * 解析审核结果（将阿里云返回的原始结果格式化为统一结构）
     */
    public function parseImageResult(array $taskResult): array
    {
        $results = [];

        foreach ($taskResult as $result) {
            $parsed = [
                'data_id'    => $result['dataId'] ?? '',
                'task_id'    => $result['taskId'] ?? '',
                'code'       => $result['code'] ?? 0,
                'message'    => $result['msg'] ?? '',
                'suggestion' => 'pass',
                'label'      => 'normal',
                'rate'       => 0.0,
                'scenes'     => [],
            ];

            if (($result['code'] ?? 0) !== 200) {
                $parsed['suggestion'] = 'error';
                $results[] = $parsed;
                continue;
            }

            // 遍历各场景结果
            $sceneResults = $result['results'] ?? [];
            $maxRate = 0;

            foreach ($sceneResults as $sceneResult) {
                $scene = $sceneResult['scene'] ?? '';
                $sceneSuggestion = $sceneResult['suggestion'] ?? 'pass';
                $sceneLabel = $sceneResult['label'] ?? 'normal';
                $sceneRate = floatval($sceneResult['rate'] ?? 0);

                $parsed['scenes'][$scene] = [
                    'suggestion' => $sceneSuggestion,
                    'label'      => $sceneLabel,
                    'rate'       => $sceneRate,
                ];

                // 取最严重的违规结果
                if ($sceneSuggestion === 'block' && $sceneRate > $maxRate) {
                    $maxRate = $sceneRate;
                    $parsed['suggestion'] = 'block';
                    $parsed['label']      = $sceneLabel;
                    $parsed['rate']       = $sceneRate;
                } elseif ($sceneSuggestion === 'review' && $parsed['suggestion'] !== 'block') {
                    $parsed['suggestion'] = 'review';
                    $parsed['label']      = $sceneLabel;
                    $parsed['rate']       = $sceneRate;
                }
            }

            // 处理违规帧信息
            if (!empty($sceneResult['frames'])) {
                $parsed['frames'] = $sceneResult['frames'];
            }

            $results[] = $parsed;
        }

        return $results;
    }

    /**
     * 检查配置是否有效
     */
    public function isConfigured(): bool
    {
        return !empty($this->accessKeyId) && !empty($this->accessKeySecret);
    }
}
