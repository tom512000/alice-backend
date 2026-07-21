<?php

namespace App\Controller;

use App\Entity\Icd10Code;
use App\Service\GeminiClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Suggère des codes CIM-10 à partir d'un motif clinique en texte libre.
 * Conçu pour éviter toute hallucination : on récupère d'abord une liste
 * fermée de codes candidats dans le référentiel (recherche textuelle),
 * puis on demande à l'IA de choisir/classer uniquement parmi ces candidats
 * (contrainte via un schéma de réponse avec enum) — jamais de génération libre.
 */
#[Route('/api/ai')]
class Icd10SuggestController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GeminiClient $gemini,
    ) {}

    #[Route('/icd10-suggest', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent() ?: '{}', true);
        $text = trim((string) (is_array($payload) ? ($payload['text'] ?? '') : ''));

        if ($text === '') {
            return new JsonResponse(['suggestions' => []]);
        }

        $candidates = $this->findCandidates($text);
        if ($candidates === []) {
            return new JsonResponse(['suggestions' => []]);
        }

        $labelByCode = array_column($candidates, 'label', 'code');
        $candidatesText = implode("\n", array_map(
            static fn (array $c) => sprintf('%s: %s', $c['code'], $c['label']),
            $candidates
        ));

        $schema = [
            'type' => 'ARRAY',
            'items' => [
                'type' => 'OBJECT',
                'properties' => [
                    'code' => ['type' => 'STRING', 'enum' => array_keys($labelByCode)],
                    'rationale' => ['type' => 'STRING'],
                ],
                'required' => ['code', 'rationale'],
            ],
        ];

        try {
            $json = $this->gemini->generate(
                prompt: sprintf(
                    "Motif clinique du patient : \"%s\"\n\nCodes CIM-10 candidats (référentiel de l'hôpital) :\n%s\n\nClasse au maximum les 3 codes les plus pertinents pour ce motif, du plus au moins pertinent, avec une courte justification.",
                    $text,
                    $candidatesText
                ),
                systemInstruction: 'Tu es un assistant de codage médical CIM-10 pour des médecins hospitaliers. '
                    . 'Tu ne dois JAMAIS inventer un code : choisis uniquement parmi les codes candidats fournis dans le prompt. '
                    . 'Si aucun candidat ne correspond vraiment, renvoie un tableau vide.',
                responseSchema: $schema,
            );
        } catch (\Throwable) {
            return new JsonResponse(['suggestions' => [], 'error' => "Suggestion IA indisponible pour le moment."]);
        }

        $parsed = json_decode($json, true);
        $suggestions = is_array($parsed) ? $parsed : [];

        $result = array_values(array_filter(array_map(
            static function (mixed $s) use ($labelByCode): ?array {
                if (!is_array($s) || !isset($labelByCode[$s['code'] ?? null])) {
                    return null;
                }
                return [
                    'code' => $s['code'],
                    'label' => $labelByCode[$s['code']],
                    'rationale' => (string) ($s['rationale'] ?? ''),
                ];
            },
            $suggestions
        )));

        return new JsonResponse(['suggestions' => $result]);
    }

    /**
     * Le référentiel CIM-10 de ce projet est de petite taille (référentiel de
     * démonstration) : on charge tout en mémoire et on filtre en PHP, insensible
     * aux accents (le texte libre saisi par le médecin ne les respecte pas
     * toujours) — plus robuste ici qu'une recherche LIKE côté base.
     *
     * @return list<array{code: string, label: string}>
     */
    private function findCandidates(string $text): array
    {
        $words = array_values(array_unique(array_filter(
            array_map($this->normalize(...), preg_split('/[^\p{L}]+/u', $text) ?: []),
            static fn (string $w) => mb_strlen($w) >= 4
        )));

        if ($words === []) {
            return [];
        }

        $all = $this->em->createQueryBuilder()
            ->select('i.code', 'i.label')
            ->from(Icd10Code::class, 'i')
            ->getQuery()->getArrayResult();

        $candidates = [];
        foreach ($all as $entry) {
            $normalizedLabel = $this->normalize($entry['label']);
            foreach ($words as $word) {
                if (str_contains($normalizedLabel, $word)) {
                    $candidates[] = $entry;
                    break;
                }
            }
        }

        return array_slice($candidates, 0, 15);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        return $ascii !== false ? $ascii : $value;
    }
}
