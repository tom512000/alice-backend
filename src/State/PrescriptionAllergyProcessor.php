<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Prescription;
use App\Service\AllergyCrossChecker;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Contrôle d'aide à la prescription : bloque l'enregistrement d'une prescription
 * dont un médicament entre en conflit avec une allergie connue du patient.
 * Le prescripteur peut passer outre en renvoyant overrideAllergyWarning = true.
 */
class PrescriptionAllergyProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $processor,
        private AllergyCrossChecker $checker,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if ($data instanceof Prescription && !$data->isOverrideAllergyWarning()) {
            $patient = $data->getConsultation()?->getPatient();
            if ($patient !== null) {
                $conflicts = $this->checker->check($patient, $data->getTreatments());
                if ($conflicts !== []) {
                    $details = implode(' ; ', array_map(
                        static fn (array $c) => sprintf('%s (allergie : %s)', $c['medicine'], $c['allergy']),
                        $conflicts
                    ));
                    throw new UnprocessableEntityHttpException(sprintf(
                        'Alerte allergie croisée : %s. Confirmez avec overrideAllergyWarning=true pour prescrire malgré tout.',
                        $details
                    ));
                }
            }
        }

        return $this->processor->process($data, $operation, $uriVariables, $context);
    }
}
