<?php
/**
 * Validasi data berdasarkan skema (cara kerjanya mirip Joi di Node.js).
 *
 * Contoh:
 *   $r = validate($_POST, [
 *       'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 120],
 *       'qty'   => ['label' => 'Jumlah', 'type' => 'int', 'min' => 1, 'max' => 5000],
 *   ]);
 *   if (!$r['ok']) { ...tampilkan $r['errors']... } else { $data = $r['data']; }
 *
 * Aturan per kolom:
 *   type        string (bawaan) | email | phone | int | enum
 *   required    true bila wajib diisi
 *   required_if ['kolom_lain', 'nilai'] -> wajib diisi hanya jika kolom_lain bernilai tertentu
 *   min, max    panjang teks (string/email/phone) atau nilai angka (int)
 *   in          daftar nilai yang boleh (untuk type enum)
 *   trim        false bila spasi tidak boleh dipotong (misal kata sandi)
 *   default     nilai bila kosong dan tidak wajib
 *   message     pesan kesalahan sendiri untuk aturan format/enum
 */
function validate(array $input, array $schema): array
{
    $data = []; $errors = [];
    foreach ($schema as $key => $rule) {
        $label = $rule['label'] ?? $key;
        $type  = $rule['type'] ?? 'string';
        $raw   = $input[$key] ?? null;
        $val   = is_string($raw) ? (($rule['trim'] ?? true) ? trim($raw) : $raw) : $raw;
        $empty = ($val === null || $val === '' || is_array($val));

        $required = !empty($rule['required']);
        if (!$required && isset($rule['required_if'])) {
            [$other, $expect] = $rule['required_if'];
            $otherVal = $input[$other] ?? null;
            $required = is_string($otherVal) && trim($otherVal) === (string)$expect;
        }
        if ($empty) {
            if ($required) { $errors[$key] = $rule['required_message'] ?? "$label wajib diisi."; }
            $data[$key] = $rule['default'] ?? '';
            continue;
        }

        $msg = $rule['message'] ?? null;
        switch ($type) {
            case 'email':
                if (!filter_var($val, FILTER_VALIDATE_EMAIL)) { $errors[$key] = $msg ?? "$label tidak valid."; continue 2; }
                break;
            case 'phone':
                if (!preg_match('/^[0-9+\-\s]{8,20}$/', $val)) { $errors[$key] = $msg ?? "$label tidak valid."; continue 2; }
                break;
            case 'int':
                if (filter_var($val, FILTER_VALIDATE_INT) === false) { $errors[$key] = $msg ?? "$label harus berupa angka bulat."; continue 2; }
                $val = (int)$val;
                if (isset($rule['min']) && $val < $rule['min']) { $errors[$key] = "$label minimal {$rule['min']}."; continue 2; }
                if (isset($rule['max']) && $val > $rule['max']) { $errors[$key] = "$label maksimal {$rule['max']}."; continue 2; }
                $data[$key] = $val;
                continue 2;
            case 'enum':
                if (!in_array($val, (array)($rule['in'] ?? []), true)) { $errors[$key] = $msg ?? "$label tidak valid."; continue 2; }
                break;
        }
        $len = mb_strlen((string)$val);
        if (isset($rule['min']) && $len < $rule['min']) { $errors[$key] = $rule['min_message'] ?? "$label minimal {$rule['min']} karakter."; continue; }
        if (isset($rule['max']) && $len > $rule['max']) { $errors[$key] = "$label maksimal {$rule['max']} karakter."; continue; }
        $data[$key] = $val;
    }
    return ['ok' => !$errors, 'data' => $data, 'errors' => $errors];
}
