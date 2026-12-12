<?php
declare(strict_types=1);

use OviLink\Core\Schema;
use OviLink\Core\Table;

/*
 * Initial OviLink schema. Timestamps are stored as UTC unix seconds (BIGINT)
 * and days as 'YYYY-MM-DD' strings so every query stays portable across
 * SQLite, PostgreSQL and MySQL/MariaDB.
 */
return [
    'up' => function (Schema $s): void {
        $s->create('users', function (Table $t) {
            $t->id();
            $t->string('email', 190);
            $t->string('password_hash', 255);
            $t->string('name', 120);
            $t->string('role', 20, false, 'user');          // user | admin
            $t->string('status', 20, false, 'active');      // active | suspended
            $t->string('plan', 40, false, 'selfhosted');    // entitlement plan key
            $t->string('locale', 12, false, 'en');
            $t->int('email_verified_at', true);
            $t->int('last_login_at', true);
            $t->int('created_at');
            $t->int('updated_at');
            $t->unique(['email']);
        });

        $s->create('sessions', function (Table $t) {
            $t->id();
            $t->string('token_hash', 64);
            $t->foreignId('user_id', 'users');
            $t->string('csrf_secret', 64);
            $t->string('user_agent', 255, true);
            $t->int('created_at');
            $t->int('last_seen_at');
            $t->int('expires_at');
            $t->unique(['token_hash']);
        });

        $s->create('profiles', function (Table $t) {
            $t->id();
            $t->foreignId('user_id', 'users');
            $t->string('slug', 64);
            $t->string('title', 120);
            $t->text('bio');
            $t->string('avatar', 120, true);
            $t->string('theme', 40, false, 'ovi');
            $t->text('design');                  // JSON: colours, fonts, background, buttons
            $t->string('seo_title', 120, true);
            $t->string('seo_description', 300, true);
            $t->string('og_image', 120, true);
            $t->bool('is_published', true);
            $t->bool('hide_branding', false);
            $t->bool('noindex', false);
            $t->int('verified_at', true);
            $t->string('verified_kind', 20, true);   // domain | manual
            $t->int('created_at');
            $t->int('updated_at');
            $t->unique(['slug']);
        });

        $s->create('blocks', function (Table $t) {
            $t->id();
            $t->foreignId('profile_id', 'profiles');
            $t->string('type', 40);
            $t->int('position', false, 0);
            $t->text('data');                    // JSON, validated by the block type
            $t->bool('is_enabled', true);
            $t->bool('is_featured', false);
            $t->int('starts_at', true);
            $t->int('ends_at', true);
            $t->int('created_at');
            $t->int('updated_at');
            $t->index(['profile_id', 'position']);
        });

        $s->create('uploads', function (Table $t) {
            $t->id();
            $t->foreignId('user_id', 'users');
            $t->string('filename', 120);
            $t->string('mime', 40);
            $t->int('size');
            $t->int('width');
            $t->int('height');
            $t->int('created_at');
            $t->unique(['filename']);
        });

        $s->create('domains', function (Table $t) {
            $t->id();
            $t->foreignId('user_id', 'users');
            $t->foreignId('profile_id', 'profiles');
            $t->string('hostname', 253);
            $t->string('token', 64);
            $t->string('status', 20, false, 'pending');   // pending | verified | failed
            $t->int('verified_at', true);
            $t->int('last_checked_at', true);
            $t->string('last_error', 255, true);
            $t->int('created_at');
            $t->unique(['hostname']);
        });

        $s->create('stats_daily', function (Table $t) {
            $t->foreignId('profile_id', 'profiles');
            $t->string('day', 10);
            $t->int('block_id', false, 0);        // 0 = profile-level metric
            $t->string('metric', 16);             // view | visitor | click | signup
            $t->int('count', false, 0);
            $t->unique(['profile_id', 'day', 'block_id', 'metric'], 'stats_daily_key_uq');
        });

        $s->create('stats_dims', function (Table $t) {
            $t->foreignId('profile_id', 'profiles');
            $t->string('day', 10);
            $t->string('dim', 16);                // referrer | device | country | browser
            $t->string('value', 100);
            $t->int('count', false, 0);
            $t->unique(['profile_id', 'day', 'dim', 'value'], 'stats_dims_key_uq');
        });

        $s->create('visitor_hashes', function (Table $t) {
            $t->string('day', 10);
            $t->string('hash', 64);
            $t->unique(['day', 'hash'], 'visitor_hashes_key_uq');
        });

        $s->create('subscribers', function (Table $t) {
            $t->id();
            $t->foreignId('profile_id', 'profiles');
            $t->int('block_id');
            $t->string('email', 190);
            $t->string('name', 120, true);
            $t->int('created_at');
            $t->unique(['profile_id', 'email']);
        });

        $s->create('abuse_reports', function (Table $t) {
            $t->id();
            $t->foreignId('profile_id', 'profiles');
            $t->string('reason', 40);
            $t->text('details');
            $t->string('reporter_email', 190, true);
            $t->string('status', 20, false, 'open');      // open | actioned | dismissed
            $t->text('resolution');
            $t->int('resolved_by', true);
            $t->int('resolved_at', true);
            $t->int('created_at');
            $t->index(['status']);
        });

        $s->create('verification_requests', function (Table $t) {
            $t->id();
            $t->foreignId('profile_id', 'profiles');
            $t->text('evidence');
            $t->string('status', 20, false, 'pending');   // pending | approved | rejected
            $t->text('admin_note');
            $t->int('decided_by', true);
            $t->int('decided_at', true);
            $t->int('created_at');
            $t->index(['status']);
        });

        $s->create('api_tokens', function (Table $t) {
            $t->id();
            $t->foreignId('user_id', 'users');
            $t->string('name', 80);
            $t->string('token_hash', 64);
            $t->string('prefix', 12);
            $t->int('last_used_at', true);
            $t->int('created_at');
            $t->unique(['token_hash']);
        });

        $s->create('password_resets', function (Table $t) {
            $t->id();
            $t->foreignId('user_id', 'users');
            $t->string('token_hash', 64);
            $t->string('purpose', 20, false, 'reset');    // reset | verify
            $t->int('expires_at');
            $t->int('created_at');
            $t->unique(['token_hash']);
        });

        $s->create('webhooks', function (Table $t) {
            $t->id();
            $t->foreignId('user_id', 'users');
            $t->string('url', 500);
            $t->string('secret', 64);
            $t->string('events', 255);
            $t->bool('is_active', true);
            $t->int('last_status', true);
            $t->int('created_at');
        });

        $s->create('settings', function (Table $t) {
            $t->string('key', 80);
            $t->text('value');
            $t->unique(['key']);
        });

        $s->create('rate_limits', function (Table $t) {
            $t->string('bucket', 128);
            $t->int('window_start');
            $t->int('count', false, 0);
            $t->unique(['bucket', 'window_start'], 'rate_limits_key_uq');
        });

        $s->create('audit_log', function (Table $t) {
            $t->id();
            $t->int('user_id', true);
            $t->string('action', 60);
            $t->string('target', 120, true);
            $t->text('meta');
            $t->int('created_at');
            $t->index(['created_at']);
        });
    },
];
