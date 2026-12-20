<?php

namespace Database\Seeders;

class StoryCopy
{
    private const LEADS = [
        'The sleeper service was nearly empty until a village brass band boarded at midnight.',
        'By February the only people on deck were a schoolteacher and the crew.',
        'A tiled passage behind a bakery opens onto a neighborhood held together by shared wells.',
        'Following an old canal reveals a quieter route between two crowded temples.',
        'For night workers the last ride home is also the first chance to catch up.',
        'In the off-season a grand lobby becomes a meeting room for a town.',
        'Beyond the bridge a single lane winds through a landscape marked by passing places.',
        'A loose joint tells a furniture maker more than a glossy catalogue ever could.',
        'The distance between two arrows can decide whether a stranger catches a train.',
        'One family of letters has to work on both a ticket stub and a station wall.',
        'A brass handle and a heavy spring turned a simple entrance into a daily obstacle.',
        'A lending cart turns a patch of pavement into a place to linger.',
        'The river bends in three different ways depending on who drew the route.',
        'A faded shop sign offers clues to a century of changing tastes.',
        'On Wednesday nights the projectionist lets the neighborhood pick the second feature.',
        'Three generations sit down to record the names of things in a kitchen.',
        'A pressing plant finds its future in a machine rescued from a scrapyard.',
        'At eleven the shutters go up and the first readers wander in.',
        'What sounds like improvisation follows an intricate timetable of corners and shifts.',
        'A basement sink and a red light give a new generation room to experiment.',
        'A motion camera reveals a second city living along the railway lines.',
        'The first signs of recovery are barely taller than a pair of boots.',
        'The survey stakes from last summer now stand on dry rock.',
        'After months of dust the first shower brings a chorus back to the hillside.',
        'A drainage ditch on the planning map is a refuge for migrating birds.',
        'A microphone lowered through a fishing hole picks up an unlikely orchestra.',
        'The instructions begin with a handful and end when the dough feels right.',
        'A baker explains why the best part of a loaf happens after it leaves the oven.',
        'Before sunrise the produce stalls trade news along with crates of herbs.',
        'Four siblings return every autumn to shake the branches of the same trees.',
        'Glass jars on the windowsill keep a record of a short growing season.',
        'Six cooks and one stove make an unlikely school for new arrivals.',
        'A directory of personal websites brings back the pleasure of getting lost.',
        'Behind a familiar library lies a network of volunteers who rarely meet.',
        'A handful of standard screws can add years to the life of a radio.',
        'A week without reception changed the way our team built its field kit.',
        'Saving a collection of old websites starts with finding a working disk drive.',
        'A retired laptop finds a second career keeping family photographs in reach.',
        'There are twelve minutes between the streetlights coming on and the sky going black.',
        'A box from the back of a fridge turns familiar streets a startling shade of green.',
        'Low sun transforms the same concrete wall every afternoon.',
        'A painted backdrop has followed one family through three generations of portraits.',
        'Without color the rhythm of windows and fire escapes takes over.',
        'Returning to one suburban corner every Sunday taught me where to look.',
        'Closing the studio on Fridays required a new way of planning Mondays.',
        'An empty square on the calendar turned out to be surprisingly hard to protect.',
        'An envelope crossed two oceans and arrived with a pressed leaf inside.',
        'Leaving the phone in a drawer made time for a forgotten ritual.',
        'An unused landing becomes a writing space with a plank and two brackets.',
        'A packet of beans and a borrowed hose brought a block of strangers together.',
    ];

    public static function fields(int $index, string $topic): array
    {
        $excerpt = self::LEADS[$index];
        $note = match (true) {
            $index < 7 => 'I put the guidebook away on the second morning. Instead I asked everyone I met where they went on a day off. The answers took me only a few blocks from where I started, and kept me there until dusk.',
            $index < 14 => 'At the workshop we spread the early sketches across the table. The first drawing was elegant. The last was covered with pencil marks, each one a record of somebody trying to use the thing and finding a small difficulty.',
            $index < 20 => 'There is no formal membership. Someone brings tea, someone remembers to unlock the door, and every few weeks a newcomer stays behind to help pack up. That last part is how the group has survived for so long.',
            $index < 26 => 'The field notebooks go back twenty years. On their own the entries look mundane: a temperature, a time, the direction of the wind. Read together they describe a season slowly shifting out of place.',
            $index < 32 => 'I asked for a precise measure and got a laugh. Humidity matters, so does the age of the ingredients. We made two batches side by side, stopping every few minutes to taste the difference.',
            $index < 38 => 'The most useful test came when we handed the project to a stranger. Within minutes she found three assumptions that nobody had thought to document. We spent the afternoon rewriting the first page of instructions.',
            $index < 44 => 'My favorite frame was the one I almost cut from the contact sheet. A figure at the margin gives the scene a sense of scale that all my carefully centered compositions lacked.',
            default => 'I kept a diary for a month. At first I counted how much I managed to get done. By the third week I was writing down conversations instead, especially the ones I would usually have cut short.'
        };
        $body = $excerpt."\n\nI first wrote about $topic on a Tuesday in March. The notebook from that trip still has a coffee stain across the first two pages. Underneath it I can make out three names and a question: who keeps this going?\n\n".$note."\n\nOn my last visit I left the notebook at home. For the first time in months, I had nowhere else to be.";

        return compact('excerpt', 'body');
    }
}
