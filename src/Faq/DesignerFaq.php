<?php

namespace App\Faq;

/**
 * Questions fréquentes des concepteurs, groupées par thème.
 * Les réponses suivent les règles réellement appliquées par le Studio et l'API.
 */
final class DesignerFaq
{
    /**
     * @var list<array{title: string, entries: list<array{question: string, answer: string}>}>
     */
    public const array THEMES = [
        [
            'title' => 'Accéder au Studio',
            'entries' => [
                [
                    'question' => 'Comment devenir concepteur ?',
                    'answer' => 'Crée ton compte sur ce site avec le lien « S\'inscrire » : un compte créé ici est un compte concepteur. Une fois connecté, le lien « Studio » apparaît dans la barre de navigation.',
                ],
                [
                    'question' => 'Puis-je aussi jouer aux chasses ?',
                    'answer' => 'Oui, depuis l\'application des joueurs, avec le même compte. Tu ne peux simplement pas t\'inscrire à une chasse conçue par l\'une de tes équipes : tu en connais les réponses.',
                ],
            ],
        ],
        [
            'title' => 'Les équipes de conception',
            'entries' => [
                [
                    'question' => 'Pourquoi faut-il une équipe ?',
                    'answer' => 'Chaque chasse appartient à une équipe de conception, pas à une personne. Tous les membres de l\'équipe peuvent donc créer, modifier et publier ses chasses et ses énigmes. Sans équipe, le Studio t\'invite d\'abord à en créer une.',
                ],
                [
                    'question' => 'Comment créer une équipe ?',
                    'answer' => 'Dans l\'onglet « Équipes », choisis un nom libre (deux équipes ne peuvent pas porter le même) et un mot de passe d\'au moins 12 caractères, avec une majuscule et un caractère spécial. Tu en deviens le fondateur, et elle devient ton équipe active.',
                ],
                [
                    'question' => 'Comment rejoindre l\'équipe d\'un collègue ?',
                    'answer' => 'Le Studio ne permet pas encore de rejoindre une équipe existante. Demande à un administrateur de t\'y ajouter : elle apparaîtra ensuite dans ton onglet « Équipes ».',
                ],
                [
                    'question' => 'À quoi sert l\'équipe active ?',
                    'answer' => 'Si tu fais partie de plusieurs équipes, l\'équipe active est celle pour laquelle tu travailles : tu vois ses chasses et les nouvelles chasses lui appartiennent. Elle est affichée en haut de chaque page du Studio, avec un lien pour en changer.',
                ],
            ],
        ],
        [
            'title' => 'Créer une chasse',
            'entries' => [
                [
                    'question' => 'Quelles informations faut-il donner ?',
                    'answer' => 'Un nom, une description, une difficulté, une durée estimée, un mode de jeu (solo ou en équipe), un nombre maximal de participants et des dates d\'ouverture et de fermeture. L\'image (JPG, PNG ou WebP, 2 Mo au plus) et le code d\'accès sont facultatifs.',
                ],
                [
                    'question' => 'À quoi sert la durée estimée ?',
                    'answer' => 'Un joueur ne peut commencer la chasse que s\'il lui reste assez de temps pour la finir avant sa fermeture. Une chasse estimée à une heure ne peut donc plus être commencée trente minutes avant sa date de fin. Une durée réaliste évite de fermer la porte trop tôt.',
                ],
                [
                    'question' => 'Solo ou en équipe, quelle différence ?',
                    'answer' => 'En solo, le nombre maximal de participants limite les joueurs inscrits. En équipe, il limite le nombre de membres par équipe de joueurs, et chaque membre joue sa propre partie. Le mode de jeu ne peut plus changer une fois des joueurs inscrits.',
                ],
                [
                    'question' => 'Comment rendre une chasse privée ?',
                    'answer' => 'Donne-lui un code d\'accès : les joueurs devront le saisir avant de commencer. Tu peux le changer ou le supprimer plus tard pour rendre la chasse publique.',
                ],
            ],
        ],
        [
            'title' => 'Les énigmes',
            'entries' => [
                [
                    'question' => 'Quels types d\'énigmes puis-je créer ?',
                    'answer' => 'Quatre : une réponse texte, un QCM, un QR code à scanner sur place et une position GPS à atteindre. L\'énoncé est un texte, une image ou les deux.',
                ],
                [
                    'question' => 'Comment une réponse texte est-elle vérifiée ?',
                    'answer' => 'Les majuscules, les accents et les espaces en trop ne comptent pas. « Cafétéria » et « cafeteria » sont donc la même réponse.',
                ],
                [
                    'question' => 'Comment préparer une énigme QR code ?',
                    'answer' => 'Saisis le texte caché dans le code : le QR code est généré automatiquement. Enregistre l\'énigme, télécharge le QR code, imprime-le et place-le sur le lieu de l\'énigme.',
                ],
                [
                    'question' => 'Quelle précision pour une énigme GPS ?',
                    'answer' => 'Le joueur doit se trouver à moins de 30 mètres du point choisi. Place le point à un endroit accessible et dégagé, où le téléphone capte bien.',
                ],
                [
                    'question' => 'Comment fonctionne le malus ?',
                    'answer' => 'Sur une énigme texte ou un QCM, chaque mauvaise réponse ajoute le malus au temps du joueur (30 secondes par défaut, modifiable). Une énigme QR code ou GPS n\'a pas de malus : seul le temps compte.',
                ],
            ],
        ],
        [
            'title' => 'Publier et modifier',
            'entries' => [
                [
                    'question' => 'Quand les joueurs voient-ils ma chasse ?',
                    'answer' => 'Quand elle est publiée et que la date du jour est entre ses dates d\'ouverture et de fermeture. Tant qu\'elle n\'est pas publiée, elle reste un brouillon que toi seul et ton équipe voyez. Tu peux la publier ou la retirer à tout moment.',
                ],
                [
                    'question' => 'Puis-je modifier une chasse déjà commencée par des joueurs ?',
                    'answer' => 'Tu peux corriger ses textes, mais plus ajouter ni supprimer d\'énigme, changer leur ordre ou le mode de jeu : cela changerait le parcours des joueurs en cours de route.',
                ],
                [
                    'question' => 'Pourquoi ne puis-je pas supprimer ma chasse ?',
                    'answer' => 'Des participants y sont inscrits, et la supprimer effacerait leur progression. Retire-la plutôt de la publication pour qu\'elle ne soit plus proposée.',
                ],
            ],
        ],
        [
            'title' => 'Le jeu côté joueurs',
            'entries' => [
                [
                    'question' => 'Comment le score d\'un joueur est-il calculé ?',
                    'answer' => 'Son temps passé sur les énigmes, plus ses malus. Le plus petit score gagne, et en cas d\'égalité le joueur qui a reçu le moins de malus passe devant. Le classement ne montre que les joueurs qui ont terminé.',
                ],
                [
                    'question' => 'Le chronomètre tourne-t-il en continu ?',
                    'answer' => 'Non. Il s\'arrête entre deux énigmes, et le joueur peut faire une pause à ce moment-là, même plusieurs jours. Une énigme commencée, en revanche, doit être terminée.',
                ],
                [
                    'question' => 'Où voir les résultats de ma chasse ?',
                    'answer' => 'Le classement de chaque chasse est public dans l\'application des joueurs.',
                ],
            ],
        ],
    ];
}
