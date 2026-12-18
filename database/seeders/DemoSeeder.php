<?php

namespace Database\Seeders;

use App\Actions\CompleteHandover;
use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Models\Faculty;
use App\Models\Item;
use App\Models\Material;
use App\Models\RemadePost;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    private const ADMIN_EMAIL = 'admin@offcut.example';

    private const TEST_EMAIL = 'jeri@offcut.example';

    public function run(): void
    {
        if (! (app()->environment('local', 'testing') || config('offcut.demo_data')) || User::where('email', self::ADMIN_EMAIL)->exists()) {
            return;
        }

        DB::transaction(function () {
            $students = $this->createAccounts();
            $materials = Material::all()->keyBy('name');
            [$maya, $rafi, $sinta] = $students;

            $acrylic = $this->createItem($students[4], $materials['Acrylic'], [
                'title' => 'Clear acrylic panel offcuts',
                'description' => 'Three clear panels left from a retail display mockup. The protective film is still on both faces.',
                'condition' => 'like_new',
                'width' => 30,
                'height' => 40,
                'thickness' => 5,
                'quantity' => 3,
                'pickup_spot' => 'Canteen foyer',
                'project_of_origin' => 'Retail display mockup',
            ]);
            $this->handover($acrylic, $students[6], 'I want to heat-bend these into a stool for my furniture studio.');
            $this->publishProject($students[6], $acrylic, 'Clear acrylic stool',
                'A full-size stool prototype for the furniture studio. The acrylic panels were heat-bent into the legs and the seat ring.',
                ['clear-acrylic-stool.jpg']);

            $foam = $this->createItem($students[3], $materials['Foam board'], [
                'title' => 'Foam board site model offcuts',
                'description' => 'Four white panels from an urban design model. A few pencil grid lines are left on the back.',
                'condition' => 'used',
                'width' => 35,
                'height' => 50,
                'thickness' => 5,
                'quantity' => 4,
                'pickup_spot' => 'Main lobby',
                'project_of_origin' => 'Urban design studio',
            ]);
            $this->handover($foam, $students[8], 'These are perfect for the base and blocks of my massing model.');
            $this->publishProject($students[8], $foam, 'Campus massing model',
                'A 1:500 massing study for new student housing. The base and the buildings are cut from foam board, and the trees are small sponge balls.',
                ['campus-massing-model.jpg']);

            $original = $this->createItem($maya, $materials['Plywood'], [
                'title' => 'Plywood model bases',
                'description' => 'Two flat plywood bases left from a structural model. The edges have been sanded.',
                'condition' => 'like_new',
                'width' => 50,
                'height' => 40,
                'thickness' => 5,
                'quantity' => 2,
                'pickup_spot' => 'Library entrance',
                'project_of_origin' => 'Structural model study',
            ]);
            $this->handover($original, $rafi, 'I can use the bases for my daylight pavilion model.');

            $leftover = $this->createItem($rafi, $materials['Plywood'], [
                'title' => 'Plywood base offcuts',
                'description' => 'Two strips left after cutting the pavilion base. Each strip has one smooth long edge.',
                'condition' => 'scraps',
                'width' => 12,
                'height' => 30,
                'thickness' => 5,
                'quantity' => 2,
                'pickup_spot' => 'Design studio entrance',
            ], $original);
            $this->handover($leftover, $sinta, 'The strips are the right size for supports in my site model.');
            $this->publishProject($rafi, $original, 'Daylight pavilion',
                'A study model for a shaded reading space. The plywood base supports a lightweight roof and frames the courtyard.',
                ['model.jpg', 'model-2.jpg']);

            $spots = ['Design studio entrance', 'Library entrance', 'Canteen foyer', 'Main lobby'];
            foreach ($this->sampleItems() as $index => $row) {
                [$title, $material, $condition, $width, $height, $thickness, $quantity, $description] = $row;
                $this->createItem($students[$index % count($students)], $materials[$material], [
                    ...compact('title', 'condition', 'width', 'height', 'thickness', 'quantity', 'description'),
                    'pickup_spot' => $spots[$index % count($spots)],
                ]);
            }

            $this->createTestAccount($students, $materials);
        });
    }

    // jeri@offcut.example: one account with every Dashboard section filled, for the class demo.
    private function createTestAccount(array $students, $materials): void
    {
        [$maya, $rafi, $sinta, $aditya, $nadia, $bima, $laras] = $students;
        $jeri = User::create([
            'name' => 'Jeri Demo', 'email' => self::TEST_EMAIL, 'password' => Hash::make(config('offcut.demo_password')),
            'faculty_id' => $maya->faculty_id, 'major' => 'Interior Design', 'whatsapp' => '12025550199',
        ]);

        // Items Jeri gave away: Eco Points for the giver and a weight bonus.
        $given = [
            ['MDF studio shelf offcuts', 'MDF', 'used', 40, 30, 9, 3, $maya, 'The shelves are a good size for my plinth.'],
            ['Plywood laser-cut frames', 'Plywood', 'like_new', 45, 35, 4, 4, $rafi, 'I need frames for my facade model.'],
            ['Foam board presentation boards', 'Foam board', 'used', 50, 70, 5, 3, $laras, 'These will back my final pinup.'],
        ];
        foreach ($given as [$title, $material, $condition, $width, $height, $thickness, $quantity, $receiver, $message]) {
            $item = $this->createItem($jeri, $materials[$material], [
                ...compact('title', 'condition', 'width', 'height', 'thickness', 'quantity'),
                'description' => 'Left over from my studio project. Clean edges and ready to reuse.',
                'pickup_spot' => 'Design studio entrance',
            ]);
            $this->handover($item, $receiver, $message);
        }

        // Items Jeri received, and the Remade Post made from one of them.
        $balsa = $this->createItem($aditya, $materials['Balsa wood'], [
            'title' => 'Balsa sheet bundle', 'condition' => 'new', 'width' => 10, 'height' => 90, 'thickness' => 3, 'quantity' => 12,
            'description' => 'A bundle of full-length balsa sheets from a model shop order.', 'pickup_spot' => 'Library entrance',
        ]);
        $this->handover($balsa, $jeri, 'I want to build the roof structure of my pavilion model.');
        $acrylic = $this->createItem($nadia, $materials['Acrylic'], [
            'title' => 'Clear acrylic sample tiles', 'condition' => 'like_new', 'width' => 15, 'height' => 15, 'thickness' => 3, 'quantity' => 6,
            'description' => 'Small clear tiles from a lighting sample board.', 'pickup_spot' => 'Canteen foyer',
        ]);
        $this->handover($acrylic, $jeri, 'These are perfect for the windows of my model.');
        $this->publishProject($jeri, $balsa, 'Balsa roof structure study',
            'A 1:50 study of a timber roof for a reading pavilion. Every rafter is cut from the balsa sheets.',
            ['balsa-wood.jpg', 'acrylic.jpg']);
        // Posted a day earlier, so Daylight pavilion stays the latest project on the home page.
        RemadePost::where('title', 'Balsa roof structure study')->update(['created_at' => now()->subDay()]);

        // Items Jeri still offers, with requests waiting for an answer.
        $offered = Item::whereIn('title', ['Thick acrylic rectangles', 'White foam board sheets', 'Cotton canvas swatches'])->get();
        foreach ($offered as $item) {
            $item->owner()->associate($jeri);
            $item->save();
        }
        $this->request($offered->firstWhere('title', 'White foam board sheets'), $sinta, 'I need clean sheets to mount my final boards.');
        $this->request($offered->firstWhere('title', 'White foam board sheets'), $bima, 'Could I use these for a cardboard robot casing?');
        $this->request($offered->firstWhere('title', 'Cotton canvas swatches'), $nadia, 'I would like to test fabric shades for my lamp.');

        // Requests Jeri sent to other students.
        $this->request(Item::where('title', 'Balsa model ribs')->first(), $jeri, 'I need ribs for a second roof study.');
        $this->request(Item::where('title', 'Corrugated cardboard sheets')->first(), $jeri, 'For the site contours of my next model.');
    }

    private function request(Item $item, User $requester, string $message): void
    {
        $request = $item->requests()->make(['requester_id' => $requester->id, 'message' => $message]);
        $request->status = RequestStatus::Pending;
        $request->save();
    }

    private function createAccounts(): array
    {
        $faculties = Faculty::pluck('id', 'name');
        $design = $faculties['School of Design'];
        $engineering = $faculties['Faculty of Engineering'];
        $computing = $faculties['School of Computer Science'];
        $password = Hash::make(config('offcut.demo_password'));
        $admin = new User([
            'name' => 'Offcut Demo Admin', 'email' => self::ADMIN_EMAIL, 'password' => $password,
            'faculty_id' => $design, 'major' => 'Interior Design',
        ]);
        $admin->is_admin = true;
        $admin->save();

        $accounts = [
            ['Maya Santoso', 'maya', $design, 'Interior Design'],
            ['Rafi Pratama', 'rafi', $engineering, 'Architecture'],
            ['Sinta Wijaya', 'sinta', $design, 'Visual Communication Design'],
            ['Aditya Putra', 'aditya', $engineering, 'Architecture'],
            ['Nadia Hartono', 'nadia', $design, 'Interior Design'],
            ['Bima Tan', 'bima', $computing, 'Computer Science'],
            ['Laras Dewi', 'laras', $design, 'Visual Communication Design'],
            ['Dimas Halim', 'dimas', $engineering, 'Industrial Engineering'],
            ['Alya Wibowo', 'alya', $design, 'Interior Design'],
            ['Kevin Lim', 'kevin', $computing, 'Computer Science'],
        ];

        return array_map(
            fn (array $account, int $index) => User::create([
                'name' => $account[0], 'email' => $account[1].'@offcut.example', 'faculty_id' => $account[2],
                'major' => $account[3], 'password' => $password,
                'whatsapp' => '120255501'.str_pad((string) ($index + 10), 2, '0', STR_PAD_LEFT),
            ]),
            $accounts,
            array_keys($accounts),
        );
    }

    private function sampleItems(): array
    {
        // Measurements are width and height in cm, thickness in mm, then Quantity.
        return [
            ['Clear acrylic canopy sheets', 'Acrylic', 'like_new', 20, 35, 3, 5, 'Five clear sheets with film on one face, cut for a roof study. The long edge can span a 30 cm opening.'],
            ['Clear acrylic display panels', 'Acrylic', 'new', 35, 25, 3, 2, 'Panels for a display stand that was built with a different finish.'],
            ['Narrow acrylic strips', 'Acrylic', 'used', 40, 15, 3, 4, 'Strips with a few light scratches for bracing or test cuts.'],
            ['Thick acrylic rectangles', 'Acrylic', 'like_new', 35, 25, 4, 2, 'Clear stock with clean edges from a signage mockup.'],
            ['White PVC facade panels', 'PVC sheet', 'like_new', 24, 31, 2, 4, 'Matte panels for facade studies, scored lightly on one edge.'],
            ['Grey PVC signage strips', 'PVC sheet', 'used', 12, 45, 1, 6, 'Thin strips left after trimming a wayfinding prototype.'],
            ['Flat MDF plinth blanks', 'MDF', 'new', 32, 32, 6, 2, 'Square blanks for small plinths or cutting jig bases.'],
            ['MDF shelf cutoffs', 'MDF', 'scraps', 14, 28, 9, 3, 'Three offset cuts with a clean rectangle away from the notches.'],
            ['MDF wall mockup boards', 'MDF', 'used', 30, 42, 3, 2, 'Smooth boards with pencil layout marks on the back.'],
            ['Plywood joint test blanks', 'Plywood', 'like_new', 18, 24, 4, 8, 'Small flat pieces for a series of joint and finish tests.'],
            ['Birch plywood platforms', 'Plywood', 'used', 34, 28, 5, 3, 'Platforms have one marked face and a clean reverse.'],
            ['Balsa model ribs', 'Balsa wood', 'new', 6, 24, 2, 10, 'Lightweight pieces for ribs, tracing or cutting short supports.'],
            ['Balsa ceiling panels', 'Balsa wood', 'like_new', 15, 30, 1, 6, 'Thin panels remaining after building a ceiling sample.'],
            ['Balsa frame pieces', 'Balsa wood', 'used', 5, 20, 3, 8, 'Flat pieces with small pencil marks from a frame study.'],
            ['Corrugated cardboard sheets', 'Cardboard', 'like_new', 45, 60, 4, 4, 'Clean sheets from a protective box, ready for site contours.'],
            ['Cardboard terrain tiles', 'Cardboard', 'used', 20, 30, 3, 8, 'The grain runs along the long edge of each tile.'],
            ['Cardboard spacer blanks', 'Cardboard', 'scraps', 12, 21, 2, 12, 'Straight sections trimmed from the corners of packaging panels.'],
            ['White foam board sheets', 'Foam board', 'new', 40, 55, 5, 3, 'Flat, clean sheets left after mounting final presentation work.'],
            ['Foam board massing pieces', 'Foam board', 'used', 16, 23, 5, 5, 'White offcuts with a few shallow score marks on one face.'],
            ['Foam board mounting strips', 'Foam board', 'like_new', 8, 45, 3, 8, 'Thin panels with factory edges along one side.'],
            ['Cotton canvas swatches', 'Fabric', 'like_new', 22, 28, 1, 4, 'Plain woven canvas for pinups, shade tests or display backing.'],
            ['Black fabric backdrop panels', 'Fabric', 'used', 40, 45, 1, 2, 'Matte fabric panels from a small photography backdrop.'],
            ['Muslin light diffuser cuts', 'Fabric', 'scraps', 24, 34, 0.5, 3, 'Three pieces trimmed from a muslin light diffuser with uneven edges.'],
            ['Acrylic glazing inserts', 'Acrylic', 'like_new', 10, 18, 2, 9, 'Small clear inserts for window openings in a scale model.'],
            ['PVC lettering blanks', 'PVC sheet', 'new', 15, 22, 1, 5, 'Clean white blanks for stencils and lettering trials.'],
            ['Foam board pinup panels', 'Foam board', 'used', 28, 38, 5, 4, 'One side has removable tape marks, and the other side is clean.'],
            ['Cardboard folding mockup stock', 'Cardboard', 'new', 26, 40, 1, 6, 'Thin pieces for experimenting with folds and creases.'],
            ['Fabric pocket squares', 'Fabric', 'like_new', 16, 16, 0.8, 7, 'Clean woven squares left after cutting pockets for sample books.'],
        ];
    }

    private function createItem(User $owner, Material $material, array $attributes, ?Item $source = null): Item
    {
        $item = new Item($attributes);
        $item->material()->associate($material);
        $item->owner()->associate($owner);
        $item->source()->associate($source);
        $item->estimated_weight = $item->calculateEstimatedWeight();
        $item->save();

        // Use the item's own photo when there is one, otherwise the material photo.
        $photo = Str::slug($item->title).'.jpg';
        if (! file_exists(database_path('seeders/photos/'.$photo))) {
            $photo = Str::slug($material->name).'.jpg';
        }

        $path = 'demo/items/'.Str::slug($item->title).'.jpg';
        $this->copyPhoto($photo, $path);
        $item->photos()->create(['path' => $path, 'position' => 0]);

        // Some items also have a second photo, for example plywood-model-bases-2.jpg.
        $secondPhoto = Str::slug($item->title).'-2.jpg';
        if (file_exists(database_path('seeders/photos/'.$secondPhoto))) {
            $this->copyPhoto($secondPhoto, 'demo/items/'.$secondPhoto);
            $item->photos()->create(['path' => 'demo/items/'.$secondPhoto, 'position' => 1]);
        }

        return $item;
    }

    private function handover(Item $item, User $receiver, string $message): void
    {
        $item->status = ItemStatus::Reserved;
        $item->save();
        $reservation = $item->requests()->make(['requester_id' => $receiver->id, 'message' => $message]);
        $reservation->status = RequestStatus::Accepted;
        $reservation->issuePin();
        $reservation->save();

        app(CompleteHandover::class)->handle($item->owner, $reservation, $reservation->pickup_pin);
    }

    private function publishProject(User $author, Item $source, string $title, string $caption, array $photos): void
    {
        $project = new RemadePost(['title' => $title, 'caption' => $caption]);
        $project->author()->associate($author);
        $project->save();
        $project->items()->attach($source);

        // The first photo is daylight-pavilion.jpg, the second daylight-pavilion-2.jpg, and so on.
        foreach ($photos as $position => $photo) {
            $path = 'demo/projects/'.Str::slug($title).($position > 0 ? '-'.($position + 1) : '').'.jpg';
            $this->copyPhoto($photo, $path);
            $project->photos()->create(['path' => $path, 'position' => $position]);
        }

        $author->pointEntries()->create([
            'reason' => 'remade_published', 'points' => 15, 'remade_post_id' => $project->id,
        ]);
    }

    private function copyPhoto(string $fixture, string $path): void
    {
        $contents = file_get_contents(database_path('seeders/photos/'.$fixture));
        if ($contents === false || ! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException('Unable to seed demo photo '.$fixture.'.');
        }
    }
}
