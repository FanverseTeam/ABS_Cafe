<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Penyedia autentikasi pengguna khusus untuk aplikasi ABS Cafe.
 *
 * Memastikan akun berstatus nonaktif tidak dapat melakukan autentikasi ulang
 * melalui cookie "remember me".
 */
class CafeUserProvider extends EloquentUserProvider
{
    /**
     * Mengambil data pengguna berdasarkan pengenal unik dan token "remember me".
     *
     * @param  mixed  $identifier
     * @param  string  $token
     * @return (Authenticatable&Model)|null
     */
    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $model = $this->createModel();

        $retrievedModel = $this->newModelQuery($model)->where(
            $model->getAuthIdentifierName(), $identifier
        )->first();

        if (! $retrievedModel) {
            return null;
        }

        // Akun nonaktif tidak boleh masuk lewat cookie remember
        if (isset($retrievedModel->status) && $retrievedModel->status !== 'aktif') {
            return null;
        }

        $rememberToken = $retrievedModel->getRememberToken();

        // Bandingkan token secara aman terhadap timing attack
        return $rememberToken && hash_equals($rememberToken, $token) ? $retrievedModel : null;
    }
}
