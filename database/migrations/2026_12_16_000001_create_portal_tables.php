<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entities', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('apps', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('url', 2048);
            $t->string('description', 60)->nullable();
            $t->string('icon_path')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->string('excerpt', 200);
            $t->text('body')->nullable();
            $t->string('sender_unit', 40);
            $t->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
            $t->dateTime('published_at')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->boolean('is_published')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->timestamps();
        });

        Schema::create('announcement_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });

        Schema::create('document_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('slug')->unique();
            $t->enum('icon_key', ['sun', 'clock', 'heart', 'plane', 'shield', 'file'])->default('file');
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            $t->enum('type', ['hr_policy', 'sop'])->default('hr_policy');
            $t->foreignId('category_id')->constrained('document_categories');
            $t->string('title', 150);
            $t->foreignId('entity_id')->nullable()->constrained('entities')->nullOnDelete();
            $t->boolean('is_public')->default(true);
            $t->boolean('is_published')->default(false);
            $t->timestamps();
        });

        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('file_path');
            $t->string('original_name');
            $t->unsignedBigInteger('size');
            $t->date('effective_date');
            $t->boolean('is_current')->default(false);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $t) {
            $t->id();
            $t->string('site_name');
            $t->string('logo_path')->nullable();
            $t->string('hr_contact_email');
            $t->string('hr_contact_phone')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 20);
            $t->string('auditable_type');
            $t->unsignedBigInteger('auditable_id');
            $t->json('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'site_settings', 'document_versions', 'documents', 'document_categories', 'announcement_attachments', 'announcements', 'apps', 'entities'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
