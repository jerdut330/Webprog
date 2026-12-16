<section class="card card-body impact-panel impact-panel-profile" aria-labelledby="profile-impact">
    <h2 id="profile-impact" class="offcut-section-title">Reuse impact</h2>
    <dl class="row row-cols-2 row-cols-sm-4 g-3 g-sm-4 mb-0 impact-stats">
        <x-impact-stat label="Materials Saved"><x-kilograms :weight="$impact['materials_saved']" /></x-impact-stat>
        <x-impact-stat label="Eco Points">{{ number_format($impact['eco_points']) }}</x-impact-stat>
        <x-impact-stat label="Verified Handovers">{{ number_format($impact['handovers']) }}</x-impact-stat>
        <x-impact-stat label="Remade projects">{{ number_format($impact['projects']) }}</x-impact-stat>
    </dl>
</section>
