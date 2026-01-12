<?php

namespace App\Service\DonneesSalle;

use App\Entity\Salle;

/**
 * Service pour extraire les informations du système d'acquisition
 */
class SystemeAcquisitionInfoService
{
    /**
     * Récupère les informations du capteur d'une salle
     */
    public function getInfosCapteur(Salle $salle): array
    {
        $capteur = null;
        $dateCreationCapteur = null;

        $systemes = $salle->getSystemesAcquisition();
        
        if ($systemes && !$systemes->isEmpty()) {
            $sa = $systemes->first();
            
            if (is_object($sa)) {
                if (method_exists($sa, 'getNomSysteme')) {
                    $capteur = $sa->getNomSysteme();
                } elseif (method_exists($sa, 'getEtat')) {
                    $capteur = $sa->getEtat();
                }

                if (method_exists($sa, 'getDateCreation')) {
                    $dateCreationCapteur = $sa->getDateCreation();
                }
            }
        }

        return [
            'capteur' => $capteur,
            'dateCreation' => $dateCreationCapteur,
        ];
    }
}
