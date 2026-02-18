<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CompaniesExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nom',
            'Raison sociale',
            'Email',
            'Téléphone',
            'Adresse',
            'Ville',
            'Pays',
            'Site web',
            'Statut',
            'Vérifié',
            'Date création',
            'Créé par',
            'Solde (FCFA)',
            'Prix par défaut',
            'Commission',
        ];
    }

    public function map($row): array
    {
        return [
            $row['ID'],
            $row['Nom'],
            $row['Raison sociale'] ?? 'N/A',
            $row['Email'],
            $row['Téléphone'],
            $row['Adresse'] ?? 'N/A',
            $row['Ville'] ?? 'N/A',
            $row['Pays'],
            $row['Site web'] ?? 'N/A',
            $this->translateStatus($row['Statut']),
            $row['Vérifié'],
            $row['Date création'],
            $row['Créé par'],
            number_format($row['Solde'], 0, ',', ' '),
            number_format($row['Prix par défaut'], 0, ',', ' '),
            $row['Commission'],
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style de l'en-tête
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '2F66A8']],
            ],
            
            // Style alterné pour les lignes
            'A2:Z' . ($this->collection()->count() + 1) => [
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'F8F9FA'],
                ],
            ],
        ];
    }

    private function translateStatus(string $status): string
    {
        $translations = [
            'active' => 'Actif',
            'inactive' => 'Inactif',
            'suspended' => 'Suspendu',
            'pending' => 'En attente',
        ];

        return $translations[$status] ?? $status;
    }
}