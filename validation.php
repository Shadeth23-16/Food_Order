<?php
// Simple input validation and sanitization helpers

function sanitize(string $value): string
{
	return trim(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

function validate_required(array $fields): array
{
	$errors = [];
	foreach ($fields as $key => $value) {
		if (is_array($value)) {
			if (empty($value)) $errors[$key] = "$key is required.";
		} else {
			if (trim((string)$value) === '') $errors[$key] = "$key is required.";
		}
	}
	return $errors;
}

function is_valid_email(string $email): bool
{
	return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_password(string $password, int $minLength = 6): bool
{
	return mb_strlen($password) >= $minLength;
}

function is_valid_phone(string $phone): bool
{
	$clean = preg_replace('/[^0-9+]/', '', $phone);
	return strlen($clean) >= 7 && strlen($clean) <= 20;
}

?>

