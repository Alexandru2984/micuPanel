<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts http(s), ssh and git remotes plus the scp-like git@host:path form
 * or an absolute local path, and rejects anything carrying embedded credentials.
 */
class RepositoryUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('#^(https?://|ssh://|git://|[\w.-]+@[\w.-]+:|/)[^\s<>"\']+$#i', $value)) {
            $fail('The :attribute must be an http(s), ssh or git remote, or an absolute path.');

            return;
        }

        if (preg_match('#^https?://[^/]*@#i', $value) || preg_match('#^[a-z]+://[^/@]*:[^/@]*@#i', $value)) {
            $fail('The :attribute must not contain a username, password or token.');
        }
    }
}
