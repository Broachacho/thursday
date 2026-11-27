<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** One place for the password format used by every user type (citizen, staff, SB member, admin). */
final class PasswordPolicy
{
    /** Shown inside the "new password" fields. */
    public const PLACEHOLDER = '8+ chars: letters, numbers & symbol (e.g. @#$!)';

    /** Shown as the browser tooltip / validation message. */
    public const TITLE = 'Use at least 8 characters with letters, numbers and a special character (e.g. @ # $ ! %).';

    /** HTML pattern: at least one letter, one number, one special character, 8+ characters. */
    public const PATTERN = '(?=.*[A-Za-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}';

    public static function rule(): Password
    {
        return Password::min(8)->letters()->numbers()->symbols();
    }
}
