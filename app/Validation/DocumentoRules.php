<?php

namespace App\Validation;

class DocumentoRules
{
    /**
     * Validates a CPF or CNPJ document number.
     */
    public function validDocumento(string $str, string &$error = null): bool
    {
        // Remove non-numeric characters
        $documento = preg_replace('/\D/', '', $str);

        if (strlen($documento) === 11) {
            return $this->validaCPF($documento);
        }

        if (strlen($documento) === 14) {
            return $this->validaCNPJ($documento);
        }

        $error = 'Documento deve ser um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.';
        return false;
    }

    protected function validaCPF(string $cpf): bool
    {
        // Check for known invalid sequences
        if (preg_match('/(\d)\1{10}/', $cpf)) {
            return false;
        }

        // Validate first check digit
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int)$cpf[$i] * (10 - $i);
        }
        $remainder = $sum % 11;
        $digit1 = ($remainder < 2) ? 0 : 11 - $remainder;

        if ((int)$cpf[9] !== $digit1) {
            return false;
        }

        // Validate second check digit
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (int)$cpf[$i] * (11 - $i);
        }
        $remainder = $sum % 11;
        $digit2 = ($remainder < 2) ? 0 : 11 - $remainder;

        return (int)$cpf[10] === $digit2;
    }

    protected function validaCNPJ(string $cnpj): bool
    {
        // Check for known invalid sequences
        if (preg_match('/(\d)\1{13}/', $cnpj)) {
            return false;
        }

        // Validate first check digit
        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int)$cnpj[$i] * $weights1[$i];
        }
        $remainder = $sum % 11;
        $digit1 = ($remainder < 2) ? 0 : 11 - $remainder;

        if ((int)$cnpj[12] !== $digit1) {
            return false;
        }

        // Validate second check digit
        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += (int)$cnpj[$i] * $weights2[$i];
        }
        $remainder = $sum % 11;
        $digit2 = ($remainder < 2) ? 0 : 11 - $remainder;

        return (int)$cnpj[13] === $digit2;
    }
}
