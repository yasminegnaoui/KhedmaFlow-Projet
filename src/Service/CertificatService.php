<?php

namespace App\Service;

use TCPDF;

class CertificatService
{
    public function generateCertificat(string $userName): string
    {
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        
        $html = '
        <style>
            .certificat { text-align: center; font-family: Arial, sans-serif; }
            .title { font-size: 28px; color: #764ba2; margin-top: 50px; }
            .subtitle { font-size: 18px; color: #667eea; margin-top: 20px; }
            .name { font-size: 32px; font-weight: bold; color: #333; margin-top: 40px; padding: 20px; border-top: 2px solid #764ba2; border-bottom: 2px solid #764ba2; }
            .message { font-size: 14px; margin-top: 40px; line-height: 1.5; }
            .date { font-size: 12px; margin-top: 50px; color: #888; }
            .signature { margin-top: 30px; font-size: 12px; }
        </style>
        <div class="certificat">
            <div class="title">🏆 CERTIFICAT D\'EXCELLENCE 🏆</div>
            <div class="subtitle">Maître du Forum - Niveau 10</div>
            <div class="name">' . htmlspecialchars($userName) . '</div>
            <div class="message">
                Ce certificat est décerné à <strong>' . htmlspecialchars($userName) . '</strong><br>
                pour son engagement exceptionnel et sa contribution remarquable<br>
                au forum KhedmaFlow.
            </div>
            <div class="date">Fait le ' . date('d/m/Y') . '</div>
            <div class="signature"><br><br>La direction de KhedmaFlow</div>
        </div>
        ';
        
        $pdf->writeHTML($html, true, false, true, false, '');
        return $pdf->Output('certificat.pdf', 'S');
    }
}