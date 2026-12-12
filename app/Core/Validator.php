<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Small declarative validator.
 *   Validator::make($input, ['email' => 'required|email|max:190'])->validated()
 * Throws HttpException(422) with field errors on failure.
 */
final class Validator
{
    private array $errors = [];
    private array $clean = [];

    private function __construct(private array $data, private array $rules)
    {
    }

    public static function make(array $data, array $rules): self
    {
        $v = new self($data, $rules);
        $v->run();
        return $v;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        if ($this->errors) {
            throw new HttpException(422, '', $this->errors);
        }
        return $this->clean;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleStr) {
            $rules = is_array($ruleStr) ? $ruleStr : explode('|', $ruleStr);
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $present = !($value === null || $value === '' || $value === []);
            if (in_array('required', $rules, true) && !$present) {
                $this->errors[$field] = 'This field is required.';
                continue;
            }
            if (!$present) {
                if (in_array('bool', $rules, true)) {
                    $this->clean[$field] = false;
                } elseif (in_array('nullable', $rules, true)) {
                    $this->clean[$field] = null;
                }
                continue;
            }
            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $err = $this->check($name, $arg, $value);
                if ($err !== null) {
                    $this->errors[$field] = $err;
                    continue 2;
                }
            }
            $this->clean[$field] = $value;
        }
    }

    private function check(string $rule, ?string $arg, mixed &$value): ?string
    {
        switch ($rule) {
            case 'required':
            case 'nullable':
                return null;
            case 'string':
                if (!is_scalar($value)) {
                    return 'Must be text.';
                }
                $value = (string) $value;
                if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) {
                    return 'Contains invalid characters.';
                }
                return null;
            case 'max':
                return is_string($value) && mb_strlen($value) > (int) $arg ? "Must be at most $arg characters." : null;
            case 'min':
                return is_string($value) && mb_strlen($value) < (int) $arg ? "Must be at least $arg characters." : null;
            case 'email':
                if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_EMAIL) || mb_strlen($value) > 190) {
                    return 'Enter a valid email address.';
                }
                $value = strtolower($value);
                return null;
            case 'int':
                if (!is_numeric($value) || (int) $value != $value) {
                    return 'Must be a whole number.';
                }
                $value = (int) $value;
                return null;
            case 'bool':
                $value = in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
                return null;
            case 'in':
                return in_array((string) $value, explode(',', (string) $arg), true) ? null : 'Choose a valid option.';
            case 'slug':
                $value = strtolower((string) $value);
                return preg_match('/^[a-z0-9](?:[a-z0-9_-]{0,62}[a-z0-9])?$/', $value) ? null : 'Use 1–64 letters, numbers, hyphens or underscores.';
            case 'url':
                $clean = UrlGuard::cleanLink((string) $value);
                if ($clean === null) {
                    return 'Enter a valid web address (https://…), email or phone number.';
                }
                $value = $clean;
                return null;
            case 'color':
                return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $value) ? null : 'Use a hex colour like #1A2B3C.';
            case 'password':
                $len = mb_strlen((string) $value);
                if ($len < 10) {
                    return 'Use at least 10 characters.';
                }
                if ($len > 200) {
                    return 'That password is too long.';
                }
                return null;
            default:
                throw new \LogicException("Unknown validation rule: $rule");
        }
    }
}
