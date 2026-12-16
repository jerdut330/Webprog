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

    public function run(): void
    {
        if (! (app()->environment('local', 'testing') || config('offcut.demo_data')) || User::where('email', self::ADMIN_EMAIL)->exists()) {
            return;
        }

        DB::transaction(function () {
            $students = $this->createAccounts();
            $materials = Material::all()->keyBy('name');
            [$maya, $rafi, $sinta] = $students;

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
            $this->publishProject($rafi, $original);

            $spots = ['Design studio entrance', 'Library entrance', 'Canteen foyer', 'Main lobby'];
            foreach ($this->sampleItems() as $index => $row) {
                [$title, $material, $condition, $width, $height, $thickness, $quantity, $description] = $row;
                $this->createItem($students[$index % count($students)], $materials[$material], [
                    ...compact('title', 'condition', 'width', 'height', 'thickness', 'quantity', 'description'),
                    'pickup_spot' => $spots[$index % count($spots)],
                ]);
            }
        });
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

        $path = 'demo/items/'.Str::slug($item->title).'.jpg';
        $this->copyPhoto(Str::slug($material->name).'.jpg', $path);
        $item->photos()->create(['path' => $path, 'position' => 0]);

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

    private function publishProject(User $author, Item $source): void
    {
        $project = new RemadePost([
            'title' => 'Daylight pavilion',
            'caption' => 'A study model for a shaded reading space. The plywood base supports a lightweight roof and frames the courtyard.',
        ]);
        $project->author()->associate($author);
        $project->save();
        $project->items()->attach($source);

        $path = 'demo/projects/daylight-pavilion.jpg';
        $this->copyPhoto('model.jpg', $path);
        $project->photos()->create(['path' => $path, 'position' => 0]);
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
