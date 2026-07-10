<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\AuditConfig;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 创建测试用户
        $user = User::factory()->create([
            'name'  => 'Test User',
            'email' => 'test@example.com',
        ]);

        // 创建全局审核配置
        AuditConfig::create([
            'user_id'          => null,
            'scenes'           => ['porn', 'terrorism', 'ad', 'live'],
            'auto_freeze'      => false,
            'callback_enabled' => false,
        ]);

        $this->command->info('数据库填充完成！');
        $this->command->info("测试账号: test@example.com / password");
    }
}
