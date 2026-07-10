<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 阿里云内容安全配置
    |--------------------------------------------------------------------------
    */
    'aliyun' => [
        // 阿里云 AccessKey
        'access_key_id'     => env('ALIYUN_ACCESS_KEY_ID', ''),
        'access_key_secret' => env('ALIYUN_ACCESS_KEY_SECRET', ''),

        // 内容安全服务端点
        'endpoint' => env('ALIYUN_GREEN_ENDPOINT', 'green.cn-shanghai.aliyuncs.com'),

        // API 版本
        'version' => '2018-05-09',

        // 区域
        'region_id' => env('ALIYUN_REGION_ID', 'cn-shanghai'),

        // 连接超时（秒）
        'connect_timeout' => env('ALIYUN_GREEN_CONNECT_TIMEOUT', 6),
        'read_timeout'    => env('ALIYUN_GREEN_READ_TIMEOUT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | 审核场景配置
    |--------------------------------------------------------------------------
    */
    'scenes' => [
        'porn'        => '色情内容检测',
        'terrorism'   => '暴恐涉政检测',
        'ad'          => '广告检测',
        'live'        => '不良场景检测',
        'antispam'    => '文本反垃圾',
        'qrcode'      => '二维码检测',
        'logo'        => 'Logo检测',
        'sface'       => '敏感人脸检测',
    ],

    /*
    |--------------------------------------------------------------------------
    | 上传配置
    |--------------------------------------------------------------------------
    */
    'upload' => [
        'disk'            => env('IMAGE_UPLOAD_DISK', 'public'),
        'path'            => env('IMAGE_UPLOAD_PATH', 'images'),
        'max_size'        => 10240, // KB = 10MB
        'allowed_types'   => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'],
        'max_file_count'  => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | 审核结果标签（中文映射）
    |--------------------------------------------------------------------------
    */
    'labels' => [
        'normal'   => ['label' => '正常',   'class' => 'success'],
        'porn'     => ['label' => '色情',   'class' => 'danger'],
        'sexy'     => ['label' => '性感',   'class' => 'warning'],
        'terrorism'=> ['label' => '暴恐',   'class' => 'danger'],
        'ad'       => ['label' => '广告',   'class' => 'warning'],
        'live'     => ['label' => '不良场景','class' => 'warning'],
        'spam'     => ['label' => '垃圾信息','class' => 'danger'],
        'contraband'=> ['label' => '违禁品', 'class' => 'danger'],
        'qrcode'   => ['label' => '含二维码', 'class' => 'info'],
        'sface'    => ['label' => '含敏感人脸','class' => 'danger'],
        'logo'     => ['label' => '含Logo', 'class' => 'info'],
        'politician'=> ['label' => '政治人物','class' => 'danger'],
    ],

    /*
    |--------------------------------------------------------------------------
    | 回调配置
    |--------------------------------------------------------------------------
    */
    'callback' => [
        'enabled' => env('ALIYUN_CALLBACK_ENABLED', false),
        'url'     => env('ALIYUN_CALLBACK_URL', ''),
        'seed'    => env('ALIYUN_CALLBACK_SEED', ''),
    ],
];
