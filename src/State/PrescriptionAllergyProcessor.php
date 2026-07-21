<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Prescription;
use App\Message\AllergyOverrideAlertMessage;
use App\Service\AllergyCrossChecker;
use App\Service\GeminiClient;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Contrôle d'aide à la prescription : bloque l'enregistrement d'une prescription
 * dont un médicament entre en conflit avec une allergie connue du patient.
 * Le prescripteur peut passer outre en renvoyant overrideAllergyWarning = true.
 *
 * La détection (AllergyCrossChecker) reste déterministe et fait seule autorité ;
 * l'IA n'intervient qu'après coup pour reformuler le conflit détecté en une
 * phrase pédagogique — elle ne décide jamais s'il y a un risque ou non.
 */
class PrescriptionAllergyProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $processor,
        private AllergyCrossChecker $checker,
        private GeminiClient $gemini,
        private MessageBusInterface $bus,
        private LoggerInterface $logger,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $conflicts = [];
        if ($data instanceof Prescription) {
            $patient = $data->getConsultation()?->getPatient();
            if ($patient !== null) {
                $conflicts = $this->checker->check($patient, $data->getTreatments());
            }

            if ($conflicts !== [] && !$data->isOverrideAllergyWarning()) {
                throw new UnprocessableEntityHttpException($this->buildMessage($conflicts));
            }
        }

        $result = $this->processor->process($data, $operation, $uriVariables, $context);

        if ($data instanceof Prescription && $conflicts !== [] && $data->isOverrideAllergyWarning() && $result instanceof Prescription) {
            try {
                $this->bus->dispatch(new AllergyOverrideAlertMessage(
                    $result->getId(),
                    $data->getUser()?->getId(),
                    $conflicts,
                ));
            } catch (\Throwable $e) {
                $this->logger->error('Échec dispatch alerte allergie override', ['exception' => $e]);
            }
        }

        return $result;
    }

    /** @param list<array{allergy: string, medicine: string}> $conflicts */
    private function buildMessage(array $conflicts): string
    {
        $details = implode(' ; ', array_map(
            static fn (array $c) => sprintf('%s (allergie : %s)', $c['medicine'], $c['allergy']),
            $conflicts
        ));

        $explanation = $this->explainWithAi($conflicts);

        return sprintf(
            'Alerte allergie croisée : %s. %sConfirmez avec overrideAllergyWarning=true pour prescrire malgré tout.',
            $details,
            $explanation !== null ? $explanation . ' ' : ''
        );
    }

    /** @param list<array{allergy: string, medicine: string}> $conflicts */
    private function explainWithAi(array $conflicts): ?string
    {
        $pairs = implode("\n", array_map(
            static fn (array $c) => sprintf('- Allergie connue : %s / Médicament prescrit : %s', $c['allergy'], $c['medicine']),
            $conflicts
        ));

        try {
            $text = $this->gemini->generate(
                prompt: "Voici un ou plusieurs conflits détectés entre les allergies connues d'un patient et des médicaments qui viennent de lui être prescrits :\n{$pairs}\n\nExplique ce risque en une ou deux phrases claires, à destination du médecin prescripteur.",
                systemInstruction: "Tu es un assistant pharmacologique. Reformule un conflit allergie-médicament déjà détecté en langage clair et concis. "
                    . "N'invente aucune information médicale au-delà de ce qui est donné ; ne donne pas d'avis sur la conduite à tenir, contente-toi d'expliquer le risque.",
            );
        } catch (\Throwable) {
            return null;
        }

        return trim($text) ?: null;
    }
}
