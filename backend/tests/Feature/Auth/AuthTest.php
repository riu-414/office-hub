<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// このファイルは「認証 API が約束どおりに動くこと」を確かめるためのもの
class AuthTest extends TestCase
{
    // テストのたびにDBを空にしてマイグレーションからやり直す
    use RefreshDatabase;

    // テストのたびにシーダを流す
    protected bool $seed = true;

    public function test_未ログインで_me_を呼ぶと401(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');
    }

    public function test_大文字のメールアドレスでもログインできる(): void
    {
        // React の画面から来た通信のふりをする（Origin が無いとセッションが使われず、ログインが 500 になる）
        $this->withHeader('Origin', 'http://localhost:5173');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'Inventory-Admin@Example.COM',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.email', 'inventory-admin@example.com');
    }

    public function test_パスワードが違うと422(): void
    {
        // ① リクエストを送る
        $this->withHeader('Origin', 'http://localhost:5173');
        $this->postJson('/api/v1/auth/login', [
            'email' => 'inventory-admin@example.com',
            'password' => 'wrong-password',
        ])
        // ② 返ってきたレスポンスを確かめる
            ->assertUnprocessable() // ステータスコードが 422 か
            ->assertJsonPath('error_code', 'VALIDATION_FAILED')
            ->assertJsonPath('errors.email.0', 'メールアドレスまたはパスワードが正しくありません。');
    }

    public function test_空で送ると日本語のエラー(): void
    {
        $this->withHeader('Origin', 'http://localhost:5173');
        $this->postJson('/api/v1/auth/login', [
            'email' => '',
            'password' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'VALIDATION_FAILED')
            ->assertJsonPath('errors.email.0', 'メールアドレスを入力してください。')
            ->assertJsonPath('errors.password.0', 'パスワードを入力してください。');
    }

    public function test_無効なユーザーはログインできない(): void
    {
        $user = User::where('email', 'staff@example.com')->first();
        $user->is_active = false;
        $user->save();

        $this->withHeader('Origin', 'http://localhost:5173');
        $this->postJson('/api/v1/auth/login', [
            'email' => 'staff@example.com',
            'password' => 'password',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error_code', 'VALIDATION_FAILED')
            ->assertJsonPath('errors.email.0', 'メールアドレスまたはパスワードが正しくありません。');
    }

    public function test_全体管理者は業務システムを持たない(): void
    {
        $this->withHeader('Origin', 'http://localhost:5173');
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_system_admin', true)
            ->assertJsonCount(0, 'data.systems');
    }

    public function test_ログアウトすると_me_が401になる(): void
    {
        // ログイン → ログアウト
        $this->withHeader('Origin', 'http://localhost:5173');
        $this->postJson('/api/v1/auth/login', [
            'email' => 'member@example.com',
            'password' => 'password',
        ])
            ->assertOk();

        $this->postJson('/api/v1/auth/logout')
            ->assertNoContent();

        // テストでは前のリクエストのログイン状態がメモリに残るため、消しておく
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');

    }
}
