<?php

namespace App\Security\Voter;

use App\Entity\RendezVous;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

class AppointmentVoter extends Voter
{
    public const VIEW = 'RDV_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VIEW && $subject instanceof RendezVous;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof UserInterface) return false;

        /** @var RendezVous $rendezvous */
        $rendezvous = $subject;

        // 1. Le médecin et l'admin peuvent TOUT voir
        if (in_array('ROLE_MEDECIN', $user->getRoles()) || in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        // 2. Le patient peut voir seulement SON rendez-vous
        return $rendezvous->getPatient() === $user;
    }
}
