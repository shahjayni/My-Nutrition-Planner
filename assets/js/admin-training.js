jQuery(document).ready(function ($) {

    /**
     * ============================================================
     * TRAINING WORKOUT BUILDER
     * ============================================================
     */

    var $daysContainer = $('#mcf-workout-days');
    var dayIndex = $daysContainer.find('.mcf-workout-day').length;


    /**
     * ------------------------------------------------------------
     * Add Workout Day
     * ------------------------------------------------------------
     */

    $('#mcf-add-workout-day').on('click', function (e) {

        e.preventDefault();

        var html = `
            <div class="mcf-workout-day"
                 data-day="${dayIndex}"
                 style="border:1px solid #ddd;padding:20px;margin-bottom:20px;background:#fff;">

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">

                    <h3 style="margin:0;">
                        Workout Day ${dayIndex + 1}
                    </h3>

                    <button type="button"
                            class="button mcf-remove-workout-day">
                        Remove Day
                    </button>

                </div>

                <table class="form-table">

                    <tr>
                        <th>
                            <label>Workout Name</label>
                        </th>

                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                name="mcf_workouts[${dayIndex}][name]"
                                placeholder="e.g. Full Body A"
                            />
                        </td>
                    </tr>

                    <tr>
                        <th>
                            <label>Workout Structure</label>
                        </th>

                        <td>
                            <textarea
                                rows="3"
                                class="large-text"
                                name="mcf_workouts[${dayIndex}][structure]"
                                placeholder="Warm-up → Main Workout → Finisher → Cool-down"
                            ></textarea>
                        </td>
                    </tr>

                </table>

                <h4>Exercises</h4>

                <table class="widefat mcf-exercise-table"
                       style="margin-bottom:15px;">

                    <thead>
                        <tr>
                            <th width="25%">Exercise</th>
                            <th>Sets</th>
                            <th>Reps</th>
                            <th>Duration</th>
                            <th>Rest</th>
                            <th>Tempo</th>
                            <th>RPE</th>
                            <th>Notes</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody class="mcf-exercises">
                    </tbody>

                </table>

                <button
                    type="button"
                    class="button mcf-add-exercise">
                    + Add Exercise
                </button>

            </div>
        `;

        $daysContainer.append(html);

        dayIndex++;

    });


    /**
     * ------------------------------------------------------------
     * Remove Workout Day
     * ------------------------------------------------------------
     */

    $daysContainer.on(
        'click',
        '.mcf-remove-workout-day',
        function (e) {

            e.preventDefault();

            if (!confirm('Are you sure you want to remove this workout day?')) {
                return;
            }

            $(this)
                .closest('.mcf-workout-day')
                .remove();

            reindexDays();

        }
    );


    /**
     * ------------------------------------------------------------
     * Add Exercise
     * ------------------------------------------------------------
     */

    $daysContainer.on(
        'click',
        '.mcf-add-exercise',
        function (e) {

            e.preventDefault();

            var $day = $(this).closest('.mcf-workout-day');

            var currentDayIndex = $day.attr('data-day');

            var $tbody = $day.find('.mcf-exercises');

            var exerciseIndex = $tbody.find('.mcf-exercise-row').length;

            var exerciseOptions = '';

            if (
                typeof mcfExerciseOptions !== 'undefined' &&
                mcfExerciseOptions !== ''
            ) {

                exerciseOptions = mcfExerciseOptions;

            } else {

                exerciseOptions =
                    '<option value="">No exercises available</option>';

            }


            var row = `
                <tr class="mcf-exercise-row">

                    <td>
                        <select
                            class="widefat"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][exercise]"
                        >
                            <option value="">
                                Select Exercise
                            </option>

                            ${exerciseOptions}

                        </select>
                    </td>

                    <td>
                        <input
                            type="number"
                            min="1"
                            class="small-text"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][sets]"
                        />
                    </td>

                    <td>
                        <input
                            type="number"
                            min="1"
                            class="small-text"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][reps]"
                        />
                    </td>

                    <td>
                        <input
                            type="text"
                            class="small-text"
                            placeholder="sec"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][duration]"
                        />
                    </td>

                    <td>
                        <input
                            type="text"
                            class="small-text"
                            placeholder="sec"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][rest]"
                        />
                    </td>

                    <td>
                        <input
                            type="text"
                            class="small-text"
                            placeholder="e.g. 3010"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][tempo]"
                        />
                    </td>

                    <td>
                        <input
                            type="number"
                            min="1"
                            max="10"
                            class="small-text"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][rpe]"
                        />
                    </td>

                    <td>
                        <textarea
                            rows="2"
                            class="large-text"
                            name="mcf_workouts[${currentDayIndex}][exercises][${exerciseIndex}][notes]"
                        ></textarea>
                    </td>

                    <td>
                        <button
                            type="button"
                            class="button mcf-remove-exercise">
                            ×
                        </button>
                    </td>

                </tr>
            `;

            $tbody.append(row);

        }
    );


    /**
     * ------------------------------------------------------------
     * Remove Exercise
     * ------------------------------------------------------------
     */

    $daysContainer.on(
        'click',
        '.mcf-remove-exercise',
        function (e) {

            e.preventDefault();

            $(this)
                .closest('.mcf-exercise-row')
                .remove();

            reindexExercises(
                $(this).closest('.mcf-workout-day')
            );

        }
    );


    /**
     * ------------------------------------------------------------
     * Re-index workout days
     * ------------------------------------------------------------
     */

    function reindexDays() {

        dayIndex = 0;

        $daysContainer
            .find('.mcf-workout-day')
            .each(function () {

                var $day = $(this);

                $day.attr('data-day', dayIndex);

                $day.find('h3').first().text(
                    'Workout Day ' + (dayIndex + 1)
                );


                /*
                 * Update workout name.
                 */

                $day.find(
                    'input[name*="[name]"]'
                ).attr(
                    'name',
                    'mcf_workouts[' + dayIndex + '][name]'
                );


                /*
                 * Update workout structure.
                 */

                $day.find(
                    'textarea[name*="[structure]"]'
                ).attr(
                    'name',
                    'mcf_workouts[' + dayIndex + '][structure]'
                );


                /*
                 * Update exercises.
                 */

                reindexExercises($day);

                dayIndex++;

            });

    }


    /**
     * ------------------------------------------------------------
     * Re-index exercises
     * ------------------------------------------------------------
     */

    function reindexExercises($day) {

        var currentDayIndex = $day.attr('data-day');

        $day
            .find('.mcf-exercise-row')
            .each(function (exerciseIndex) {

                $(this)
                    .find('select, input, textarea')
                    .each(function () {

                        var $field = $(this);

                        var name = $field.attr('name');

                        if (!name) {
                            return;
                        }

                        name = name.replace(
                            /mcf_workouts\[\d+\]\[exercises\]\[\d+\]/,
                            'mcf_workouts[' +
                            currentDayIndex +
                            '][exercises][' +
                            exerciseIndex +
                            ']'
                        );

                        $field.attr('name', name);

                    });

            });

    }


});