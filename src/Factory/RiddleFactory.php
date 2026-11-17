<?php

namespace App\Factory;

use App\Entity\Riddle;
use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use Faker\UniqueGenerator;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Riddle>
 */
final class RiddleFactory extends PersistentObjectFactory
{
    /**
     * énigmes texte : titre, indice et réponse vont ensemble.
     *
     * @var list<array{title: string, locationText: string, solution: string}>
     */
    private const TEXT_RIDDLES = [
        ['title' => 'Le gardien des livres', 'locationText' => 'Je prête sans jamais rien vendre et je demande le silence. Qui suis-je ?', 'solution' => 'bibliotheque'],
        ['title' => 'La pause café', 'locationText' => 'On y fait la queue entre deux cours pour un expresso.', 'solution' => 'cafeteria'],
        ['title' => 'Le grand tableau', 'locationText' => 'Toutes les salles et tous les horaires y sont affichés.', 'solution' => 'emploi du temps'],
        ['title' => 'La salle aux gradins', 'locationText' => 'Des centaines de places en pente face à un seul bureau.', 'solution' => 'amphitheatre'],
        ['title' => 'Le sacre des rois', 'locationText' => 'Monument de Reims où les rois de France étaient couronnés.', 'solution' => 'cathedrale'],
        ['title' => 'Les bulles de Reims', 'locationText' => 'Boisson pétillante qui a rendu la région célèbre.', 'solution' => 'champagne'],
        ['title' => 'Le sourire de pierre', 'locationText' => 'Statue souriante de la cathédrale, symbole de la ville.', 'solution' => 'ange au sourire'],
        ['title' => 'Le badge oublié', 'locationText' => 'Sans elle, impossible d\'emprunter un livre ou de payer au restaurant universitaire.', 'solution' => 'carte etudiante'],
    ];

    /**
     * QCM : la première réponse est la bonne, les trois suivantes sont fausses.
     *
     * @var list<array{title: string, locationText: string, choices: list<string>}>
     */
    private const MULTIPLE_CHOICE_RIDDLES = [
        ['title' => 'La couleur du hall', 'locationText' => 'De quelle couleur sont les chaises du hall d\'entrée ?', 'choices' => ['Orange', 'Bleu', 'Vert', 'Gris']],
        ['title' => 'Le nombre d\'étages', 'locationText' => 'Combien d\'étages compte le bâtiment principal ?', 'choices' => ['Trois', 'Deux', 'Cinq', 'Un seul']],
        ['title' => 'L\'année de fondation', 'locationText' => 'En quelle année l\'université de Reims a-t-elle été créée ?', 'choices' => ['1971', '1945', '1988', '2001']],
        ['title' => 'Le fleuve de Reims', 'locationText' => 'Quelle rivière traverse la ville de Reims ?', 'choices' => ['La Vesle', 'La Marne', 'La Seine', 'L\'Aisne']],
        ['title' => 'La porte romaine', 'locationText' => 'Comment s\'appelle l\'arc romain du nord de la ville ?', 'choices' => ['Porte de Mars', 'Porte de Paris', 'Arc de Reims', 'Porte Saint-Remi']],
        ['title' => 'Le département', 'locationText' => 'Dans quel département se trouve Reims ?', 'choices' => ['Marne', 'Aisne', 'Ardennes', 'Aube']],
        ['title' => 'Le tram rémois', 'locationText' => 'Combien de lignes de tramway circulent à Reims ?', 'choices' => ['Deux', 'Une', 'Quatre', 'Six']],
    ];

    /**
     * lieux où sont cachés les QR codes.
     *
     * @var list<array{code: string, title: string, locationText: string}>
     */
    private const QR_CODE_PLACES = [
        ['code' => 'BU', 'title' => 'Le code des rayonnages', 'locationText' => 'Au dos du dernier rayonnage de la bibliothèque.'],
        ['code' => 'CAF', 'title' => 'Le code du comptoir', 'locationText' => 'Sous le comptoir de la cafétéria.'],
        ['code' => 'AMP', 'title' => 'Le code de l\'amphi', 'locationText' => 'Derrière la porte de l\'amphithéâtre.'],
        ['code' => 'HAL', 'title' => 'Le code de l\'accueil', 'locationText' => 'Près du panneau d\'affichage du hall.'],
        ['code' => 'GYM', 'title' => 'Le code du gymnase', 'locationText' => 'À l\'entrée du gymnase, côté vestiaires.'],
        ['code' => 'LAB', 'title' => 'Le code du laboratoire', 'locationText' => 'Sur la porte de la salle de travaux pratiques.'],
    ];

    /**
     * points GPS réels dans Reims.
     *
     * @var list<array{title: string, locationText: string, latitude: float, longitude: float}>
     */
    private const GPS_PLACES = [
        ['title' => 'Le parvis de la cathédrale', 'locationText' => 'Face à la façade, au pied de la statue de Jeanne d\'Arc.', 'latitude' => 49.253600, 'longitude' => 4.033400],
        ['title' => 'La place d\'Erlon', 'locationText' => 'Près de la fontaine, au cœur de la place piétonne.', 'latitude' => 49.255900, 'longitude' => 4.029300],
        ['title' => 'La porte de Mars', 'locationText' => 'Au pied de l\'arc romain, côté boulevard.', 'latitude' => 49.261000, 'longitude' => 4.030000],
        ['title' => 'La basilique Saint-Remi', 'locationText' => 'Sur le parvis de la basilique.', 'latitude' => 49.242000, 'longitude' => 4.042000],
        ['title' => 'Le parc de Champagne', 'locationText' => 'À l\'entrée principale du parc.', 'latitude' => 49.240500, 'longitude' => 4.048000],
        ['title' => 'La gare centre', 'locationText' => 'Devant l\'horloge de la gare.', 'latitude' => 49.259400, 'longitude' => 4.024500],
        ['title' => 'Le campus Moulin de la Housse', 'locationText' => 'Devant la bibliothèque universitaire du campus.', 'latitude' => 49.243500, 'longitude' => 4.062000],
    ];

    private static UniqueGenerator $catalogDraw;

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return Riddle::class;
    }

    /**
     * toutes les énigmes du catalogue redeviennent disponibles (à appeler à chaque nouvelle chasse).
     */
    public static function resetCatalogDraw(): void
    {
        self::$catalogDraw = new UniqueGenerator(self::faker());
    }

    /**
     * réponses du QCM d'un titre du catalogue : la bonne puis les fausses.
     *
     * @return array{0: string, 1: list<string>}
     */
    public static function choicesOf(string $title): array
    {
        foreach (self::MULTIPLE_CHOICE_RIDDLES as $riddle) {
            if ($riddle['title'] === $title) {
                return [$riddle['choices'][0], \array_slice($riddle['choices'], 1)];
            }
        }

        throw new \InvalidArgumentException(sprintf('QCM "%s" absent du catalogue', $title));
    }

    /**
     * le type est tiré en premier, puis les champs sont remplis selon ce type.
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        $type = self::faker()->randomElement(RiddleType::cases());
        $penalty = $type->hasPenalty();

        return [
            'hunt' => HuntFactory::new(),
            'type' => $type,
            'difficulty' => self::faker()->randomElement(RiddleDifficulty::cases()),
            'riddleOrder' => self::faker()->numberBetween(1, 15),
            'malus' => $penalty ? self::faker()->numberBetween(1, 10) * 5 : 0,
            'locationImage' => null,
            'solution' => null,
            'latitude' => null,
            'longitude' => null,
            ...$this->contentOf($type),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }

    /**
     * tirage sans remise : une même entrée ne revient pas tant que le catalogue n'est pas épuisé
     * (le scénario remet le tirage à zéro à chaque chasse).
     *
     * @template T
     *
     * @param list<T> $catalog
     *
     * @return T
     */
    private function pick(array $catalog): mixed
    {
        // tirage séparé de celui de Faker : le remettre à zéro ne touche pas aux e-mails ni aux numéros de chasse
        self::$catalogDraw ??= new UniqueGenerator(self::faker());

        try {
            return self::$catalogDraw->randomElement($catalog);
        } catch (\OverflowException) {
            self::resetCatalogDraw();

            return self::$catalogDraw->randomElement($catalog);
        }
    }

    /**
     * titre, indice et champs propres au type d'énigme.
     *
     * @return array<string, mixed>
     */
    private function contentOf(RiddleType $type): array
    {
        switch ($type) {
            case RiddleType::TEXT:
                return $this->pick(self::TEXT_RIDDLES);

            case RiddleType::MULTIPLE_CHOICE:
                $riddle = $this->pick(self::MULTIPLE_CHOICE_RIDDLES);

                return ['title' => $riddle['title'], 'locationText' => $riddle['locationText']];

            case RiddleType::QR_CODE:
                $place = $this->pick(self::QR_CODE_PLACES);

                // même format que les QR codes imprimés : RQ-<lieu>-2026-<numéro>
                return [
                    'title' => $place['title'],
                    'locationText' => $place['locationText'],
                    'solution' => sprintf('RQ-%s-2026-%02d', $place['code'], self::faker()->numberBetween(1, 20)),
                ];

            case RiddleType::GPS:
                $place = $this->pick(self::GPS_PLACES);

                // léger décalage (une vingtaine de mètres) pour ne pas avoir deux points identiques
                return [
                    'title' => $place['title'],
                    'locationText' => $place['locationText'],
                    'latitude' => sprintf('%.6f', $place['latitude'] + self::faker()->randomFloat(6, -0.0002, 0.0002)),
                    'longitude' => sprintf('%.6f', $place['longitude'] + self::faker()->randomFloat(6, -0.0002, 0.0002)),
                ];
        }
    }
}
