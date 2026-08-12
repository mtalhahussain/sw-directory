<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        \DB::table('pages')->truncate();

        Page::firstOrCreate(
            ['slug' => 'for-foretag'],
            [
                'title'        => 'För företag',
                'content'      => '<p>Är ditt företag redan listat på Företagskatalogen, men känns det som att '
                    . 'ni drunknar bland tusentals andra listningar? Ni är inte ensamma om den känslan. Varje '
                    . 'dag söker människor över hela Sverige efter just den typ av tjänst ni erbjuder – '
                    . 'frågan är bara om det är er profil de hittar, eller en konkurrents. En Premium-profil '
                    . 'är vårt sätt att se till att det blir er.</p>'

                    . '<h3>Varför spelar synlighet så stor roll?</h3>'
                    . '<p>De flesta kunder bestämmer sig långt innan de ringer eller mejlar. De jämför namn, '
                    . 'läser recensioner, tittar på bilder och kollar om företaget verkar seriöst och aktivt. '
                    . 'En knapphändig, gratis listning ger dem inget att gå på – och då går de vidare till '
                    . 'nästa träff i listan. Med en Premium-profil får ni en egen liten hemsida inne i '
                    . 'katalogen, byggd för att svara på precis de frågorna innan besökaren ens behöver '
                    . 'ställa dem.</p>'

                    . '<h3>Vad ingår i en Premium-profil?</h3>'
                    . '<p>Vi har byggt Premium-profilen utifrån vad som faktiskt får besökare att ta '
                    . 'kontakt – inte bara fina ord, utan konkreta funktioner som gör skillnad varje dag:</p>'
                    . '<ul>'
                    . '<li><strong>Prioriterad placering.</strong> Er profil visas högre upp i sökresultat och '
                    . 'på kategorisidor, före vanliga gratislistningar, så fler hittar er först.</li>'
                    . '<li><strong>Verifieringsmärke och egen hero-bild.</strong> En tydlig bock och ett stort '
                    . 'bildutrymme högst upp signalerar seriositet redan innan besökaren scrollat en '
                    . 'centimeter.</li>'
                    . '<li><strong>Tjänster, certifieringar och öppettider.</strong> Visa exakt vad ni '
                    . 'erbjuder, vilka certifieringar och godkännanden ni har, och när ni faktiskt går att nå '
                    . '– inga gissningar för besökaren.</li>'
                    . '<li><strong>Bildgalleri och sociala länkar.</strong> Visa upp tidigare jobb, lokaler '
                    . 'eller team, och koppla era sociala kanaler så besökaren kan lära känna er på flera '
                    . 'sätt.</li>'
                    . '<li><strong>Vanliga frågor (FAQ).</strong> Besvara de frågor ni ändå får varje vecka '
                    . 'direkt på profilen – det sparar tid för både er och kunden.</li>'
                    . '<li><strong>Kontaktformulär direkt till er.</strong> Förfrågningar skickas rakt till er '
                    . 'e-post samma sekund de skickas in, utan mellanhänder och utan att ni behöver logga in '
                    . 'i ännu ett system.</li>'
                    . '</ul>'

                    . '<h3>Så går uppgraderingen till</h3>'
                    . '<p>Vi har medvetet hållit processen enkel och personlig – ingen kassa, inget '
                    . 'automatiskt abonnemang och inga bindningstider att hålla koll på:</p>'
                    . '<ol>'
                    . '<li>Ni hör av er till oss med företagsnamn och organisationsnummer.</li>'
                    . '<li>Vi återkopplar med information om innehåll, tidsplan och vad ni behöver skicka in '
                    . '(bilder, tjänster, öppettider med mera).</li>'
                    . '<li>Vi bygger och publicerar er Premium-profil, och ni är redo att ta emot fler '
                    . 'förfrågningar.</li>'
                    . '</ol>'

                    . '<h3>Vi finns här för er</h3>'
                    . '<p>Företagskatalogen drivs av ett litet team som svarar på riktigt – ingen '
                    . 'chattbot, ingen kö i flera dagar. Har ni frågor innan ni bestämmer er, funderingar på '
                    . 'vägen eller vill uppdatera något i efterhand är vi bara ett meddelande bort. Målet är '
                    . 'att er profil ska kännas lika omhändertagen som er egen verksamhet.</p>'

                    . '<p><strong>Redo att synas bättre?</strong> Kontakta oss med ert företagsnamn och '
                    . 'organisationsnummer, så återkommer vi med hur ni kommer igång.</p>',
                'excerpt'         => 'Uppgradera till en Premium-profil – synas högre upp, visa tjänster och '
                    . 'öppettider, och få förfrågningar direkt till er inkorg.',
                'meta_title'      => 'För företag – Premium-profil på Företagskatalogen',
                'meta_description'=> 'Så fungerar en Premium-profil på Företagskatalogen: prioriterad '
                    . 'placering, egen profilsida och förfrågningar direkt till er e-post.',

                'title_en'     => 'For businesses',
                'content_en'   => '<p>Is your business already listed on Företagskatalogen, but it feels like '
                    . 'you\'re drowning among thousands of other listings? You\'re not alone in that feeling. '
                    . 'Every day, people across Sweden search for exactly the kind of service you offer – the '
                    . 'only question is whether it\'s your profile they find, or a competitor\'s. A Premium '
                    . 'profile is our way of making sure it\'s yours.</p>'

                    . '<h3>Why does visibility matter so much?</h3>'
                    . '<p>Most customers make up their mind long before they call or email. They compare '
                    . 'names, read reviews, look at photos, and check whether the business seems active and '
                    . 'trustworthy. A bare-bones, free listing gives them nothing to go on – so they move on '
                    . 'to the next result. With a Premium profile, you get your own mini-website inside the '
                    . 'directory, built to answer those questions before the visitor even has to ask.</p>'

                    . '<h3>What\'s included in a Premium profile?</h3>'
                    . '<p>We built the Premium profile around what actually gets visitors to reach out – not '
                    . 'just nice words, but concrete features that make a difference every day:</p>'
                    . '<ul>'
                    . '<li><strong>Priority placement.</strong> Your profile shows up higher in search '
                    . 'results and category pages, ahead of regular free listings, so more people find you '
                    . 'first.</li>'
                    . '<li><strong>Verified badge and your own hero image.</strong> A clear checkmark and a '
                    . 'large image area at the top signal credibility before the visitor has even '
                    . 'scrolled.</li>'
                    . '<li><strong>Services, certifications and opening hours.</strong> Show exactly what you '
                    . 'offer, which certifications and approvals you hold, and when you can actually be '
                    . 'reached – no guesswork for the visitor.</li>'
                    . '<li><strong>Photo gallery and social links.</strong> Show off past work, premises or '
                    . 'your team, and link your social channels so visitors can get to know you in more ways '
                    . 'than one.</li>'
                    . '<li><strong>Frequently asked questions (FAQ).</strong> Answer the questions you get '
                    . 'every week directly on the profile – saving time for both you and the customer.</li>'
                    . '<li><strong>Contact form straight to you.</strong> Inquiries land in your inbox the '
                    . 'moment they\'re submitted, with no middlemen and no extra system to log into.</li>'
                    . '</ul>'

                    . '<h3>How the upgrade works</h3>'
                    . '<p>We\'ve deliberately kept the process simple and personal – no checkout, no '
                    . 'automatic subscription, and no contract lock-ins to keep track of:</p>'
                    . '<ol>'
                    . '<li>You get in touch with us with your business name and registration number.</li>'
                    . '<li>We get back to you with details on content, timeline, and what you need to send '
                    . 'over (photos, services, opening hours, etc.).</li>'
                    . '<li>We build and publish your Premium profile, and you\'re ready to receive more '
                    . 'inquiries.</li>'
                    . '</ol>'

                    . '<h3>We\'re here for you</h3>'
                    . '<p>Företagskatalogen is run by a small team that actually answers – no chatbot, no '
                    . 'multi-day queue. Whether you have questions before deciding, thoughts along the way, or '
                    . 'want to update something later, we\'re just a message away. The goal is for your '
                    . 'profile to feel as looked-after as your own business.</p>'

                    . '<p><strong>Ready to get more visibility?</strong> Contact us with your business name '
                    . 'and registration number, and we\'ll get back to you on how to get started.</p>',
                'excerpt_en'   => 'Upgrade to a Premium profile – rank higher, showcase your services and '
                    . 'opening hours, and get inquiries straight to your inbox.',
                'meta_title_en'       => 'For businesses – Premium profile on Företagskatalogen',
                'meta_description_en'=> 'How a Premium profile works on Företagskatalogen: priority '
                    . 'placement, your own profile page, and inquiries straight to your email.',

                'location'     => 'footer',
                'sort_order'   => 0,
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        Page::firstOrCreate(
            ['slug' => 'om-oss'],
            [
                'title'        => 'Om oss',
                'content'      => '<p>Företagskatalogen.se är Sveriges smartaste företagskatalog – vi samlar '
                    . 'information om över en miljon svenska företag på ett ställe, så att du slipper leta på '
                    . 'tio olika sajter för att hitta det du behöver. Ett sökfält, en träfflista, all '
                    . 'information du behöver för att fatta ett bra beslut.</p>'

                    . '<h3>Vad vi gör</h3>'
                    . '<p>Vi samlar och strukturerar offentlig företagsinformation – organisationsnummer, '
                    . 'bransch, adress och ekonomisk information – och kompletterar den med sådant som gör '
                    . 'listningen levande: recensioner, öppettider, tjänster, certifieringar och '
                    . 'kontaktuppgifter. Resultatet är en katalog där du kan söka, jämföra och höra av dig '
                    . 'direkt till företaget du hittar, utan omvägar.</p>'

                    . '<h3>För dig som letar efter ett företag</h3>'
                    . '<p>Oavsett om du letar efter en hantverkare i din stad, vill kontrollera ett '
                    . 'organisationsnummer eller jämföra ekonomisk information mellan bolag i samma bransch – '
                    . 'du hittar det snabbt hos oss. Sökningen är gratis och kräver inget konto.</p>'

                    . '<h3>För dig som driver ett företag</h3>'
                    . '<p>Ditt företag finns med i katalogen som standard, helt kostnadsfritt. Vill ni synas '
                    . 'ännu mer – med en egen profilsida, bilder, tjänster och ett kontaktformulär direkt till '
                    . 'er inkorg – kan ni läsa mer på vår sida <a href="' . url('/sida/for-foretag') . '">För '
                    . 'företag</a>.</p>'

                    . '<h3>Vårt löfte</h3>'
                    . '<p>Vi strävar efter att hålla informationen korrekt och uppdaterad, och att göra det '
                    . 'enkelt att hitta rätt – oavsett om du är en enskild person eller ett företag. Har du '
                    . 'frågor, hittar du fel uppgifter eller vill du bara höra av dig – vi finns här.</p>',
                'excerpt'      => 'Sveriges smartaste företagskatalog – sök, jämför och hitta rätt bland över '
                    . 'en miljon svenska företag, helt kostnadsfritt.',
                'meta_title'      => 'Om oss – Företagskatalogen',
                'meta_description'=> 'Företagskatalogen.se samlar information om över en miljon svenska '
                    . 'företag på ett ställe – sök, jämför och hitta rätt kostnadsfritt.',

                'title_en'     => 'About us',
                'content_en'   => '<p>Företagskatalogen.se is Sweden\'s smartest business directory – we '
                    . 'gather information on over a million Swedish companies in one place, so you don\'t '
                    . 'have to search ten different sites to find what you need. One search field, one list '
                    . 'of results, all the information you need to make a good decision.</p>'

                    . '<h3>What we do</h3>'
                    . '<p>We collect and structure public business information – registration number, '
                    . 'industry, address and financial information – and complement it with what makes a '
                    . 'listing come alive: reviews, opening hours, services, certifications and contact '
                    . 'details. The result is a directory where you can search, compare and reach out '
                    . 'directly to the business you find, with no detours.</p>'

                    . '<h3>For those looking for a business</h3>'
                    . '<p>Whether you\'re looking for a tradesperson in your city, want to check a '
                    . 'registration number, or compare financial information between companies in the same '
                    . 'industry – you\'ll find it quickly with us. Searching is free and requires no '
                    . 'account.</p>'

                    . '<h3>For those running a business</h3>'
                    . '<p>Your business is included in the directory by default, completely free. Want even '
                    . 'more visibility – with your own profile page, photos, services and a contact form '
                    . 'straight to your inbox – read more on our <a href="' . url('/sida/for-foretag') . '">'
                    . 'For businesses</a> page.</p>'

                    . '<h3>Our promise</h3>'
                    . '<p>We strive to keep information accurate and up to date, and to make it easy to find '
                    . 'the right match – whether you\'re an individual or a business. If you have questions, '
                    . 'spot incorrect information, or just want to say hi – we\'re here.</p>',
                'excerpt_en'   => 'Sweden\'s smartest business directory – search, compare and find the right '
                    . 'match among over a million Swedish companies, completely free.',
                'meta_title_en'       => 'About us – Företagskatalogen',
                'meta_description_en'=> 'Företagskatalogen.se gathers information on over a million Swedish '
                    . 'companies in one place – search, compare and find the right match for free.',

                'location'     => 'footer',
                'sort_order'   => 1,
                'is_published' => true,
                'published_at' => now(),
            ]
        );
    }
}
