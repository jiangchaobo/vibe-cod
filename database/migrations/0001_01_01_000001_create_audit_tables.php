<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 审核任务表：每次提交审核创建一个任务
     */
    public function up(): void
    {
        // 审核任务表
        Schema::create('audit_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('提交用户');
            $table->string('task_id', 64)->unique()->comment('阿里云返回的 taskId');
            $table->string('data_id', 128)->nullable()->index()->comment('业务数据标识');
            $table->string('status')->default('pending')->comment('审核状态: pending/pass/block/review/error');
            $table->string('suggestion')->nullable()->comment('建议: pass/block/review');
            $table->json('scenes')->nullable()->comment('审核场景');
            $table->json('request_params')->nullable()->comment('请求参数快照');
            $table->string('callback_url')->nullable()->comment('回调地址');
            $table->string('seed')->nullable()->comment('回调seed');
            $table->timestamp('requested_at')->nullable()->comment('请求发送时间');
            $table->timestamp('completed_at')->nullable()->comment('审核完成时间');
            $table->timestamps();
        });

        // 审核图片记录表
        Schema::create('audit_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_task_id')->constrained()->cascadeOnDelete()->comment('所属审核任务');
            $table->string('image_id', 128)->nullable()->comment('阿里云返回图片ID');
            $table->string('original_name')->comment('原始文件名');
            $table->string('file_path')->comment('存储路径');
            $table->string('file_url')->nullable()->comment('访问URL');
            $table->string('mime_type', 50)->nullable()->comment('MIME类型');
            $table->integer('file_size')->default(0)->comment('文件大小(字节)');
            $table->integer('width')->default(0)->comment('宽度');
            $table->integer('height')->default(0)->comment('高度');
            $table->string('md5', 32)->nullable()->comment('文件MD5');
            $table->string('status')->default('pending')->comment('审核状态');
            $table->string('suggestion')->nullable()->comment('建议');
            $table->string('label')->nullable()->comment('违规标签');
            $table->decimal('rate', 5, 2)->default(0)->comment('置信度');
            $table->json('scene_results')->nullable()->comment('各场景审核结果详情');
            $table->json('frames')->nullable()->comment('违规帧/位置信息');
            $table->text('extra')->nullable()->comment('扩展信息');
            $table->timestamps();
        });

        // 审核统计表（按天汇总）
        Schema::create('audit_statistics', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique()->comment('统计日期');
            $table->integer('total_count')->default(0)->comment('审核总数');
            $table->integer('pass_count')->default(0)->comment('通过数');
            $table->integer('block_count')->default(0)->comment('拦截数');
            $table->integer('review_count')->default(0)->comment('复核数');
            $table->integer('error_count')->default(0)->comment('异常数');
            $table->json('label_distribution')->nullable()->comment('违规标签分布');
            $table->timestamps();
        });

        // 审核配置表（用户级配置）
        Schema::create('audit_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete()->comment('用户ID, null为全局配置');
            $table->json('scenes')->nullable()->comment('启用的审核场景');
            $table->boolean('auto_freeze')->default(false)->comment('违规是否自动冻结');
            $table->boolean('callback_enabled')->default(false)->comment('是否开启回调');
            $table->string('callback_url')->nullable()->comment('回调地址');
            $table->string('callback_seed')->nullable()->comment('回调seed');
            $table->json('biz_type')->nullable()->comment('自定义业务类型');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_configs');
        Schema::dropIfExists('audit_statistics');
        Schema::dropIfExists('audit_images');
        Schema::dropIfExists('audit_tasks');
    }
};
