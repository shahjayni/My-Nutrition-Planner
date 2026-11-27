jQuery(function ($) {

    'use strict';

    /* 1. CONFIGURATION */
    const activityMultipliers = {
        sedentary: 1.2,
        light: 1.375,
        moderate: 1.55,
        active: 1.725,
        extremely_active: 1.9
    };

    const goalSettings = {
        'lose-weight': {
            calorieMultiplier: 0.85,
            proteinMultiplier: 2.0
        },
        'muscle-gain': {
            calorieMultiplier: 1.10,
            proteinMultiplier: 1.8
        },
        'build-strength': {
            calorieMultiplier: 1.05,
            proteinMultiplier: 1.8
        },
        'improve-fitness': {
            calorieMultiplier: 1.0,
            proteinMultiplier: 1.8
        },
        'eat-better': {
            calorieMultiplier: 1.0,
            proteinMultiplier: 1.8
        }
    };

    /* 2. HELPER FUNCTIONS */
    function escapeHTML(value) {
        return String(value == null ? '' : value).replace(
            /[&<>"']/g,
            function (character) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[character];
            }
        );
    }

    function formatNumber(value) {
        return Math.round(Number(value) || 0).toLocaleString();
    }

    /*function showError(message) {
        alert(message || 'Something went wrong. Please try again.');
    }*/
    function showError(message) {
        const $result = getPlanContainer();
    
        $result
            .html(
                '<div class="mcf-inline-error" role="alert">' +
                    escapeHTML(message || 'Something went wrong. Please try again.') +
                '</div>'
            )
            .show();
    }

    function getPlanContainer() {
        let $container = $('#mcf-plan-result').first();
        if (!$container.length) {
            $container = $('#eat-plan-results').first();
        }

        if (!$container.length) {
            $container = $('<div id="mcf-plan-result"></div>');
            $('#mcf-preview-panel').after($container);
        }
        return $container;
    }

    /* 3. MCF QUESTIONNAIRE ENGINE */
    const MCF = {
        config: {
            goal: {
                label: 'Goal',
                type: 'pill',
                preview: 1,
                default: 'improve-fitness'
            },
            experience: {
                label: 'Experience',
                type: 'pill',
                preview: 1,
                default: 'beginner'
            },
            location: {
                label: 'Training Location',
                type: 'pill',
                preview: 1,
                default: 'both'
            },
            days: {
                label: 'Workout Days',
                type: 'pill',
                preview: 1,
                default: '3'
            },
            duration: {
                label: 'Workout Duration',
                type: 'pill',
                preview: 1,
                default: '30'
            },
            plan_length: {
                label: 'Plan length',
                type: 'pill',
                preview: 1,
                default: '6'
            },
            allergy: {
                label: 'Allergies',
                type: 'pill-multiselect',
                preview: 1,
                default: 'none'
            },
            dietary_requirements: {
                label: 'Dietary Requirements',
                type: 'pill',
                preview: 1,
                default: 'balanced'
            },
            gender: {
                label: 'Gender',
                type: 'pill',
                preview: 0
            },
            age: {
                label: 'Age',
                type: 'number',
                suffix: 'Years',
                preview: 0
            },
            height: {
                label: 'Height',
                type: 'number',
                suffix: 'cm',
                preview: 0
            },
            weight: {
                label: 'Weight',
                type: 'number',
                suffix: 'kg',
                preview: 0
            },
            activity: {
                label: 'Calorie details',
                type: 'select',
                preview: 1
            }
        },


        /* QUESTIONNAIRE STATE */
        state: {},

        /* INITIALIZE */

        init: function () {
            this.buildState();
            this.bindEvents();
            this.renderPreview();
        },

        /* CREATE EMPTY STATE */
        buildState: function () {
            const self = this;
            $.each(self.config, function (field, config) {
                self.state[field] = {
                    question: config.label,
                    preview: config.preview,
                    value: '',
                    label: ''
                };
            });
        },

        /* EVENT BINDING */
        bindEvents: function () {
            const self = this;

            /* MULTISELECT PILLS */
            $(document).on('click', '.mcf-pill-multiselect', function () {
                const button = $(this);
                const field = button.data('field');
                const value = String(button.attr('data-value'));
                const allergyID = button.attr('data-term-id');

                const state = self.state[field];
                if (!state) return;

                // Toggle selection.
                button.toggleClass('active');

                // Ensure arrays exist.
                if (!Array.isArray(state.value)) {
                    state.value = [];
                    state.allergyID = [];
                }

                // Add selected value.
                if (button.hasClass('active')) {
                    if (!state.value.includes(value)) {
                        state.value.push(value);
                        if (allergyID !== undefined) {
                            state.allergyID.push(allergyID);
                        }
                    }
                } else {
                    // Remove selected value.
                    state.value = state.value.filter(function (item) {
                        return item !== value;
                    });
                    if (allergyID !== undefined) {
                        state.allergyID = state.allergyID.filter(function (item) {
                            return String(item) !== String(allergyID);
                        });
                    }
                }

                // Update selected labels.
                state.label = button
                    .closest('.mcf-pill-group')
                    .find('.mcf-pill-multiselect.active')
                    .map(function () {
                        return $.trim($(this).attr('data-label') || $(this).text());
                    })
                    .get()
                    .join(', ');

                // Enable/disable Next button.
                const nextButton = document.getElementById('mcf-next-question');
                if (nextButton) {
                    nextButton.disabled = !state.label;
                }
                self.renderPreview();
            });

            /* RECOMMENDED OPTION */
            $(document).on('click', '.mcf-use-recommendation', function (e) {
                e.preventDefault();
                e.stopPropagation();

                const button = $(this);
                const field = String(button.data('field'));
                const value = String(button.data('value'));

                const targetPill = button
                    .closest('.mcf-question')
                    .find('.mcf-pill')
                    .filter(function () {
                        return (String($(this).attr('data-field')) === field && String($(this).attr('data-value')) === value);
                    })
                    .first();

                if (targetPill.length) {
                    targetPill[0].click();
                }
            });

            /* SINGLE SELECT PILLS */
            /*$(document).on('click', '.mcf-pill', function () {
                const button = $(this);
                const field = button.data('field');
                const value = button.attr('data-value');
                const label = button.attr('data-label') || $.trim(button.text());

                const state = self.state[field];
                if (!state) return;

                button
                    .closest('.mcf-pill-group')
                    .find('.mcf-pill')
                    .removeClass('active');
                button.addClass('active');

                state.value = value;
                state.label = label;

                // Goal ID.
                if (field === 'goal') {
                    state.goalID = button.attr('data-goal-id');
                }
                // Dietary term ID.
                if (field === 'dietary_requirements') {
                    state.dietaryID = button.attr('data-term-id');
                }
                self.renderPreview();
            });*/
            $(document).on('click', '.mcf-pill', function (e) {

                e.preventDefault();
            
                const button = $(this);
                const field = button.data('field');
                const value = button.attr('data-value');
                const label = button.attr('data-label') || $.trim(button.text());
            
                const state = self.state[field];
                if (!state) return;
            
                button
                    .closest('.mcf-pill-group')
                    .find('.mcf-pill')
                    .removeClass('active');
            
                button.addClass('active');
            
                state.value = value;
                state.label = label;
            
                if (field === 'goal') {
                    state.goalID = button.attr('data-goal-id');
                }
            
                if (field === 'dietary_requirements') {
                    state.dietaryID = button.attr('data-term-id');
                }
                
                // Apply combined recommendations.
                if (field === 'goal' || field === 'experience' || field === 'days') {
                    applyCombinedRecommendations(field);
                }
            
                self.renderPreview();
            });

            /* NUMBER INPUTS */
            $(document).on('input change', '.mcf-input', function () {
                const input = $(this);
                const field = input.data('field');
                const value = $.trim(input.val());

                const state = self.state[field];
                if (!state) return;
                state.value = value;

                if (value !== '') {
                    if (self.config[field].suffix) {
                        state.label = value + ' ' + self.config[field].suffix;
                    } else {
                        state.label = value;
                    }
                } else {
                    state.label = '';
                }

                self.renderPreview();
            });

            /* SELECT INPUTS */
            $(document).on('change', '.mcf-select', function () {
                const select = $(this);
                const field = select.data('field');
                const value = select.val();
                const label = select.find('option:selected').text();

                const state = self.state[field];
                if (!state) return;

                state.value = value;
                state.label = value ? label : '';

                self.renderPreview();
            });

        },

        /* RENDER QUESTIONNAIRE PREVIEW */
        renderPreview: function () {
            const self = this;

            let html = '';
            html += '<div class="mcf-preview-wrapper">';
            html += '<h3>Your Plan Summary</h3>';
            html += '<div class="mcf-preview-list">';

            $.each(self.config, function (field, config) {
                if (self.state[field].preview != 1) return;

                let label = self.state[field].label;
                let value = '-';

                // Display age, height and weight under calorie details.
                if (field === 'activity' && self.state[field].value !== '') {
                    const details = [];

                    if (self.state.age.value !== '') {
                        details.push(self.state.age.value + ' yrs');
                    }
                    if (self.state.height.value !== '') {
                        details.push(self.state.height.value + ' cm');
                    }
                    if (self.state.weight.value !== '') {
                        details.push(self.state.weight.value + ' kg');
                    }
                    label = details.join(' | ');
                }


                if (label !== '') {
                    value = escapeHTML(label);

                    // Find the question containing this field.
                    const questions = document.querySelectorAll('#mcf-questionnaire .mcf-question');
                    const activeQuestion = document.querySelector('#mcf-questionnaire .mcf-question.is-active');
                    const isEditingThisField = activeQuestion && activeQuestion.querySelector('[data-field="' + field + '"]');

                    // Show edit button when not editing this question.
                    if (!isEditingThisField) {
                        value += ' <button type="button" class="mcf-edit-button" data-edit-field="' + escapeHTML(field) + '">Edit</button>';
                    }
                }

                html += '<div class="mcf-preview-row">';
                html += '<div class="mcf-preview-label">' + escapeHTML(config.label) + '</div>';
                html += '<div class="mcf-preview-value" data-field="' + escapeHTML(field) + '">' + value + '</div>';
                html += '</div>';
            });


            html += '<div class="mcf-preview-row">';
            html += '<div class="mcf-preview-label">See your plan first. No payment needed to view it.</div>';
            html += '</div>';
            html += '<div class="mcf-preview-row eat-tab-target-preview"></div>';
            html += '<div id="eat-plan-results"></div>';
            html += '</div>';
            html += '</div>';

            $('#mcf-preview-panel').html(html);
        },

        /* VALIDATE ALL STATE */

        validate: function () {
            const self = this;
            let valid = true;

            $.each(self.state, function (field, item) {
                if (Array.isArray(item.value)) {
                    if (!item.value.length) {
                        valid = false;
                        return false;
                    }
                } else if (item.value === '') {
                    valid = false;
                    return false;
                }
            });
            return valid;
        },

        /* RETURN STATE */
        getData: function () {
            return this.state;
        },

        /* RESET */
        reset: function () {
            const self = this;
            $('.mcf-pill').removeClass('active');
            $('.mcf-pill-multiselect').removeClass('active');
            $('.mcf-input').val('');
            $('.mcf-select').val('');

            $.each(self.state, function (field) {
                self.state[field].value = '';
                self.state[field].label = '';
                delete self.state[field].goalID;
                delete self.state[field].allergyID;
                delete self.state[field].dietaryID;
            });
            self.renderPreview();
        },

        /* DEBUG */
        debug: function () {
            console.clear();
            console.table(this.state);
        }
    };

    /* 4. INITIALIZE QUESTIONNAIRE */
    MCF.init();
    window.MCF = MCF;
    
    /* COMBINED RECOMMENDATION MATRIX */
    function applyCombinedRecommendations(changedField) {
    
        const goal = MCF.state.goal.value;
        const experience = MCF.state.experience.value;
    
        // Both answers are required.
        if (!goal || !experience) return;
    
        const recommendations = {
            'lose-weight': {
                beginner: {
                    days: '3',
                    duration: '45',
                    planLength: '6',
                    twoDays: '8'
                },
                intermediate: {
                    days: '4',
                    duration: '45',
                    planLength: '8',
                    twoDays: '12'
                }
            },
            'build-strength': {
                beginner: {
                    days: '3',
                    duration: '45',
                    planLength: '8',
                    twoDays: '12'
                },
                intermediate: {
                    days: '4',
                    duration: '60',
                    planLength: '12',
                    twoDays: '12'
                }
            },
            'improve-fitness': {
                beginner: {
                    days: '3',
                    duration: '30',
                    planLength: '6',
                    twoDays: '8'
                },
                intermediate: {
                    days: '4',
                    duration: '45',
                    planLength: '8',
                    twoDays: '12'
                }
            },
            'eat-better': {
                beginner: {
                    days: '2',
                    duration: '30',
                    planLength: '4',
                    twoDays: '6'
                },
                intermediate: {
                    days: '3',
                    duration: '45',
                    planLength: '6',
                    twoDays: '8'
                }
            }
        };
    
        const rule = recommendations[goal]?.[experience];
        if (!rule) return;
    
        // Update selected pill, questionnaire state and label.
        function updatePill(field, value) {
            const $pills = $('.mcf-pill[data-field="' + field + '"]');
            const $target = $pills.filter(function () {
                return String($(this).attr('data-value')) === String(value);
            }).first();
    
            if (!$target.length) {
                console.warn('Recommendation option not found:', field, value);
                return;
            }
    
            $pills.removeClass('active');
            $target.addClass('active');
    
            MCF.state[field].value = String(value);
            MCF.state[field].label = $target.attr('data-label') || $.trim($target.text());
    
            // Update the recommendation card button.
            const $card = $target.closest('.mcf-question').find('.mcf-recommendation-card');
    
            if ($card.length) {
                $card.find('.mcf-use-recommendation').attr('data-value', value);
    
                let title = '';
                if (field === 'days') {
                    title = 'We recommend ' + value + ' days a week';
                } else if (field === 'duration') {
                    title = 'We recommend ' + value + ' minutes';
                } else if (field === 'plan_length') {
                    title = 'We recommend ' + value + ' weeks';
                }
    
                $card.find('h4').text(title);
                $card.find('p').text('This recommendation is based on your goal and experience level.');
            }
        }
    
        // Goal or experience changed:
        // Update all three recommendations.
        if (changedField === 'goal' || changedField === 'experience') {
            updatePill('days', rule.days);
            updatePill('duration', rule.duration);
    
            // Use the recommended days to determine plan length.
            const planLength = rule.days === '2' ? rule.twoDays : rule.planLength;
            updatePill('plan_length', planLength);
        }
    
        // Days changed manually:
        // Only recalculate the plan length.
        if (changedField === 'days') {
            const selectedDays = String(MCF.state.days.value);
            const planLength = selectedDays === '2' ? rule.twoDays : rule.planLength;
            updatePill('plan_length', planLength);
        }
        
        updateRecommendedBadge('days', rule.days);
        updateRecommendedBadge('duration', rule.duration);
        updateRecommendedBadge('plan_length', MCF.state.days.value === '2' ? rule.twoDays : rule.planLength);
    
        MCF.renderPreview();
    }

    function updateRecommendedBadge(field, recommendedValue) {
        const $pills = $('.mcf-pill[data-field="' + field + '"]');
        $pills.removeClass('mcf-pill-recommended');
        $pills.find('.mcf-recommended-badge').remove();
    
        const $recommendedPill = $pills.filter(function () {
            return String($(this).attr('data-value')) === String(recommendedValue);
        }).first();
    
        if ($recommendedPill.length) {
            $recommendedPill.addClass('mcf-pill-recommended');
            $recommendedPill.append(
                '<span class="mcf-recommended-badge">RECOMMENDED</span>'
            );
        }
    }

    /* 5. CALCULATE CALORIES AND MACROS */
    function calculateNutrition(quizData) {

        const age = Number(quizData.age.value);
        const height = Number(quizData.height.value);
        const weight = Number(quizData.weight.value);
        const sex = quizData.gender.value;
        const activityValue = quizData.activity.value;
        const goalValue = quizData.goal.value;
        const activity = activityMultipliers[activityValue];
        const goal = goalSettings[goalValue];

        if ( !age || !height || !weight || !activity || !goal || !sex ) {
            return null;
        }

        // Mifflin-St Jeor calculation.
        const sexAdjustment = sex === 'male' ? 5 : -161; // Mifflin-St Jeor BMR calculation.
        const bmr = (10 * weight) + (6.25 * height) - (5 * age) + sexAdjustment;
        const maintenance = bmr * activity; // Calculate maintenance calories.
        
        const adjustedCalories = maintenance * goal.calorieMultiplier; // Apply goal-based percentage adjustment.
        let calories = Math.round(adjustedCalories / 25) * 25; // Round to nearest 25 calories.
        const minimumCalories = sex === 'female' ? 1200 : 1500; // Apply minimum calorie limits.
        calories = Math.max(calories, minimumCalories);
        
        const protein = Math.round( weight * goal.proteinMultiplier ); // Calculate protein (grams).
        const fats = Math.round( weight * 0.8); // Calculate fat (grams).
        const carbs = Math.max( 0, Math.round((calories - (protein * 4) - (fats * 9)) / 4));

        return {
            bmr: Math.round(bmr * 10) / 10,
            maintenance_calories: Math.round(maintenance * 10) / 10,
            target_calories: calories,
            protein: protein,
            carbs: carbs,
            fats: fats
        };
    }
    
    /* 6. SHOWS LOADING SCREEN */
    function showPlanLoadingScreen(nutritionData) {
        const data = nutritionData.nutritionData;
        const questionnaire = data.questionnaire;
        const calculation = data.calculation;
        const goal = questionnaire.goal.label;
        const location = questionnaire.location.label.toLowerCase();
        const days = questionnaire.days.label;
        const calories = Math.round(calculation.target_calories);
    
        const messages = [
            `Choosing ${days} a week for ${location}`,
            `Filtering recipes for your ${goal} goal`,
            `Setting your range: about ${calories.toLocaleString('en-US')} cal`
        ];
    
        const $loading = $('<div>', {
            class: 'mcf-plan-loading'
        });
    
        // Spinner and heading.
        $loading.append('<div class="mcf-loading-spinner"></div>');
        $loading.append('<h2>Building your plan...</h2>');
    
        const $messages = $('<div>', {
            class: 'mcf-loading-messages'
        });
    
        // Create all steps in pending state.
        messages.forEach(function(message, index) {
    
            const $item = $('<div>', {
                class: 'mcf-loading-item'
            });
    
            const $check = $('<span>', {
                class: 'mcf-loading-check'
            });
    
            const $text = $('<span>', {
                class: 'mcf-loading-text',
                text: message
            });
    
            $item.append($check, $text);
    
            $messages.append($item);
    
            // Activate each step sequentially.
            setTimeout(function() {
                $item.addClass('is-active');
            }, 850 * (index + 1));
    
        });
    
        $loading.append($messages);
    
        // Display loading screen.
        const $result = getPlanContainer();
        $result.empty().show().append($loading);
    }

    /* 7. BUILD MY PLAN BUTTON */
	function validateBodyMeasurements(answers) {

		const height = Number(answers.height.value);
		const weight = Number(answers.weight.value);
		const gender = answers.gender.value;

		if (!['male', 'female'].includes(gender)) {
			showError('Please select your gender.');
			return false;
		}

		if (!Number.isFinite(height) || height < 120 || height > 230) {
			showError('Please enter a height between 120 and 230 cm.');
			return false;
		}

		if (!Number.isFinite(weight) || weight < 35 || weight > 250) {
			showError('Please enter a weight between 35 and 250 kg.');
			return false;
		}

		return true;
	}
	$(document).on('blur', '.mcf-input[type="number"]', function () {

        const $input = $(this);
        const value = $input.val().trim();
        const min = Number($input.attr('min'));
        const max = Number($input.attr('max'));
        const $question = $input.closest('.mcf-sub-question');
        const $error = $question.find('.mcf-field-error');
        const $input_name = $input.attr('data-field');
        const $input_unit = $question.find('span').text();
        
        // Clear previous error.
        $error.text('').hide();
        $input.removeClass('mcf-invalid');
    
        // Ignore empty fields (handled by your existing required validation).
        if (value === '') {
            return;
        }
    
        const number = Number(value);
        if (number < min || number > max) {
    
            let message = '';
    
            if ($input_name == 'age') {
                message = 'Sorry, My Central Fitness plans are for adults 18 and over.';
            } else {
                message = 'Enter a ' + $input_name + ' from ' + min + ' to ' + max + ' ' + $input_unit +'.';
            }
    
            $error.html(message).show();
            $input.addClass('mcf-invalid');
        }
    });
    
    /*$(document).on('input', '.mcf-input[type="number"]', function () {
        const $input = $(this);
    
        $input.removeClass('mcf-invalid');
        $input.next('.mcf-field-error').text('');
    });*/
    $(document).on('click.mcfBuildPlan', '.mcf-build-plan', function (e) {
        // Only allow genuine user clicks, not programmatic clicks.
        if (!e.originalEvent || !e.originalEvent.isTrusted) {
            return;
        }
        
        e.preventDefault();
        // Only allow the actual final navigation button to submit AJAX.
        if (this.id !== 'mcf-next-question') {
            return;
        }
        if (currentQuestion !== totalQuestions-1) {
            return;
        }
        
        const button = $(this);
        if (button.prop('disabled')) return;

        const originalText = button.text();
        
        // Get questionnaire data.
        const quizData = MCF.getData();
        
        // Calculate nutrition.
        const calculation = calculateNutrition(quizData);
        if (!calculation) {
            showError('Please complete all personal and calorie details.');
            return;
        }

        // Display calorie and macro target.
        /*let html = '';
        html += '<div class="eat-tab-target">';
        html += '<h3>Eat Tab Target</h3>';
        html += '<div class="calories">' + formatNumber(calculation.target_calories) + ' cal/day</div>';
        html += '<div class="classifications">';
        html += '<div>' + calculation.protein + 'g<span>protein</span></div>';
        html += '<div>' + calculation.carbs + 'g<span>carbs</span></div>';
        html += '<div>' + calculation.fats + 'g<span>fats</span></div>';
        html += '</div>';
        html += '</div>';
        $('.eat-tab-target-preview').html(html);*/

        // Prepare exact PHP AJAX data structure.
        const nutritionData = {
            nutritionData: {
                questionnaire: quizData,
                calculation: calculation
            }
        };

        // Store for debugging or reuse.
        window.mcfNutritionData = nutritionData;
        
        // Disable button.
        button.prop('disabled', true).text('Building your plan...');
        //const $result = getPlanContainer();
        //$result.html('<div class="mcf-loading-message">Preparing your personalised nutrition plan...</div>');
        // Hide questionnaire and show custom loader.
        $('#mcf-question-section').hide();
        showPlanLoadingScreen(nutritionData);
        scrollScreen();

        // Check AJAX configuration.
        if (!mcfPlanConfig.ajax_url || !mcfPlanConfig.nonce) {
            button.prop('disabled', false).text(originalText);
            showError('AJAX URL or security nonce is missing. Please check your PHP script localization.');
            return;
        }
        
        // Record when loading starts.
        const loadingStartedAt = Date.now();
        
        // Minimum loading duration.
        const minimumLoadingTime = 4000;
        
        // Calculate remaining loading time.
        function finishAfterLoading(callback) {
            const elapsedTime = Date.now() - loadingStartedAt;
            const remainingTime = Math.max(0, minimumLoadingTime - elapsedTime);
            setTimeout(callback, remainingTime);
        }

        /* AJAX: FIND NUTRITION PLAN */
		const $result = $('#mcf-plan-result');
        $.ajax({
            url: mcfPlanConfig.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'mcf_find_nutrition_plan',
                nonce: mcfPlanConfig.nonce,
                nutrition_data: JSON.stringify(nutritionData)
            },
            success: function (response) {
                finishAfterLoading(function() {
                    if (!response.success) {
                        $result.empty();
						let msg_html = '';
						msg_html += '<div class="mcf-plan-layout">';
						msg_html += '<div class="mcf-plan-main">';
						msg_html += '<div class="mcf-plan-heading">';
						msg_html += '<div class="mcf-eyebrow">WORKING ON YOUR PLAN</div>';
						msg_html += '<h2>' + 'Your Personalised Fitness Plan' + '</h2>';
						msg_html += '</div>';
						msg_html += '<div class="mcf-reasons">' + response.data.message + '</div>';
						msg_html += '</div>';
						msg_html += '</div>';
						
                        //showError(response.data && response.data.message ? response.data.message : 'Unable to generate your nutrition plan.');
						getPlanContainer().html(msg_html).show();
                        //return;
                    }
                    console.log('Matched Nutrition Plan:', response.data);
                    
                    // Render complete plan.
                    if (response.success) {
						renderNutritionPlan(response.data);
					}
                    
                    jQuery('#path-step-1').removeClass('active');
                    jQuery('#path-step-1').addClass('completed');
                    jQuery('#path-step-1 span').html('&#10003;');
                    jQuery('#path-step-2').addClass('active');
                    jQuery('.path-progress-status').html("You're on step 2");
                    
                    // Scroll to generated plan.
                    /*const $target = getPlanContainer();
                    if ($target.length) {
                        $('html, body').animate({
                            scrollTop: $target.offset().top - 30
                        }, 500);
                    }*/
                    button.prop('disabled', false).text(originalText);
                });
                
            },
            error: function (xhr) {
                console.error('Nutrition plan AJAX error:', xhr.responseText);
                
                finishAfterLoading(function() {
                    $result.empty();
                    showError('Something went wrong while generating your plan. Please try again.');
                    button.prop('disabled', false).text(originalText);
                });
            },
            complete: function () {
                button.prop('disabled', false).text(originalText);
            }
        });
    });

    /* 8. RENDER COMPLETE NUTRITION PLAN */
    function renderNutritionPlan(data) {
        /*
         * Expected PHP response:
         *
         * {
         *   plan: {},
         *   day_one: {},
         *   answers: {},
         *   reasons: [],
         *   workout_preview: [],
         *   plan_token: ""
         * }
         */

        const plan = data.plan || {};
        const day = data.day_one || {};
        const answers = data.answers || {};
        const reasons = data.reasons || [];
        const exercises = data.workout_preview || [];
        const meals = day.meals || plan.meals || [];
        let html = '';
        html += '<div class="mcf-plan-layout">';

        /* MAIN COLUMN */
        html += '<div class="mcf-plan-main">';

        /* Heading */
        html += '<div class="mcf-plan-heading">';
        html += '<div class="mcf-eyebrow">YOUR PLAN IS READY</div>';
        html += '<h2>' + escapeHTML(plan.title || plan.plan_title || 'Your Personalised Fitness Plan') + '</h2>';
        html += '</div>';

        /* Statistics */
        html += '<div class="mcf-stat-grid">';

        html += createStatCard( 'Calories', formatNumber(plan.calories || (data.calculation && data.calculation.target_calories)), 'per day' );
        html += createStatCard( 'Protein', formatNumber(plan.protein || (data.calculation && data.calculation.protein)) + ' g', 'per day' );
        html += createStatCard( 'Training', formatNumber(plan.training_days) + ' \u00D7 ' + formatNumber(plan.training_duration), 'days \u00D7 minutes' );
        html += createStatCard( 'Block', formatNumber(plan.duration || plan.plan_length || 6) + ' wks', 'then we review' );
        html += '</div>';

        /* PERSONALIZED REASONS */
        html += '<div class="mcf-reasons">';
        html += '<h3>Because you said...</h3>';

        reasons.forEach(function (reason) {
            html += '<div class="mcf-reason-item">';
            html += '<div class="mcf-reason-title">';
            html += '<span class="mcf-check">\u2713</span>';
            html += '<strong>' + escapeHTML(reason.title) + '</strong>';
            html += '</div>';
            html += '<p>' + escapeHTML(reason.description) + '</p>';
            html += '</div>';
        });
        html += '</div>';

        /* DAY 1 PREVIEW */
        html += '<div class="mcf-day-preview">';
        html += '<div class="mcf-eyebrow">PREVIEW \u00B7 DAY 1</div>';
        html += '<h3>Day 1</h3>';

        /* Workout */
        html += '<div class="mcf-preview-section">';
        html += '<h4>Workout \u00B7 ' + formatNumber(plan.training_duration) + ' min</h4>';


        if (exercises.length) {
            exercises.forEach(function (exercise) {
                html += '<div class="mcf-preview-row">';
                html += '<span>' + escapeHTML(exercise.title || exercise.name) + '</span>';
                
                if (exercise.sets || exercise.reps) {
                    html += '<strong>' + escapeHTML(exercise.sets || 3) + ' \u00D7 ' + escapeHTML(exercise.reps || 10) + '</strong>';
                }
                html += '</div>';
            });
        } else {
            html += '<p class="mcf-muted">Your workout details will be available in your full plan.</p>';
        }
        html += '</div>';

        /* FOUR MEAL SLOTS */
        html += '<div class="mcf-preview-section">';
        html += '<h4>Meals</h4>';

        if (meals.length) {
            meals.forEach(function (meal) {
                const mealCalories = meal.totals ? meal.totals.calories : meal.calories;
                html += '<div class="mcf-preview-row">';
                html += '<span>';
                html += escapeHTML(meal.label || meal.type || 'Meal') + ' \u00B7 ' + escapeHTML(meal.title || meal.name || '');
                html += '</span>';

                if (mealCalories !== undefined) {
                    html += '<strong>' + formatNumber(mealCalories) + ' cal</strong>';
                }
                html += '</div>';
            });
        } else {
            html += '<p class="mcf-muted">No meals available for the preview.</p>';
        }
        html += '</div>';

        /* Daily totals */
        const totals = day.totals || {};
        if (totals.calories !== undefined) {
            html += '<div class="mcf-day-totals">';
            html += '<span>Day 1 total</span>';
            html += '<strong>';
            html += formatNumber(totals.calories) + ' cal';
            if (totals.protein !== undefined) {
                html += ' \u00B7 ' + formatNumber(totals.protein) + ' g protein';
            }
            html += '</strong>';
            html += '</div>';
        }
        html += '</div>'; // Day preview

        /* REGISTRATION FORM */
        html += renderRegistrationForm(data.plan_token || '');
        html += '</div>'; // Main column
        html += '</div>'; // Layout

        getPlanContainer().html(html);
    }

    /* 9. STATISTIC CARD */
    function createStatCard(label, value, description) {
        let html = '';
        html += '<div class="mcf-stat-card">';
        html += '<span>' + escapeHTML(label) + '</span>';
        html += '<strong>' + escapeHTML(value) + '</strong>';
        html += '<small>' + escapeHTML(description) + '</small>';
        html += '</div>';
        return html;
    }

    /* 10. REGISTRATION FORM */
    function renderRegistrationForm(planToken) {
        const termsUrl = mcfPlanConfig.terms_url || '';
        const privacyUrl = mcfPlanConfig.privacy_url || '';
        const termsText = termsUrl ? '<a href="' + escapeHTML(termsUrl) + '" target="_blank" rel="noopener">Terms</a>' : '<strong>Terms</strong>';
        const privacyText = privacyUrl ? '<a href="' + escapeHTML(privacyUrl) + '" target="_blank" rel="noopener">Privacy Policy</a>' : '<strong>Privacy Policy</strong>';
        let html = '';

        html += '<div class="mcf-registration">';
        html += '<h3>Save your plan and start Day 1</h3>';
        html += '<p>7 days free. We remind you before it ends. Cancel in two clicks.</p>';
        html += '<form id="mcf-register-plan-form">';

        // Plan token.
        html += '<input type="hidden" name="plan_token" value="' + escapeHTML(planToken) + '">';

        // First name.
        html += '<div class="mcf-form-group">';
        html += '<label for="mcf-first-name">First name</label>';
        html += '<input type="text" id="mcf-first-name" name="first_name" required>';
        html += '</div>';

        // Email.
        html += '<div class="mcf-form-group">';
        html += '<label for="mcf-email">Email</label>';
        html += '<input type="email" id="mcf-email" name="email" required>';
        html += '</div>';

        // Mobile.
        html += '<div class="mcf-form-group">';
        html += '<label for="mcf-mobile">Mobile (optional, for reminders)</label>';
        html += '<input type="tel" id="mcf-mobile" name="mobile" placeholder="04xx xxx xxx">';
        html += '</div>';

        // Password.
        html += '<div class="mcf-form-group">';
        html += '<label for="mcf-password">Password</label>';
        html += '<input type="password" id="mcf-password" name="password" minlength="8" required>';
        html += '<small>At least 8 characters.</small>';
        html += '</div>';

        // Age confirmation and terms.

        html += '<div class="mcf-checkbox-group">';
        html += '<label>';
        html += '<input type="checkbox" name="age_confirmation" value="1" required>';
        html += '<span>I confirm I am 18 or older and agree to the ' + termsText + ' and ' + privacyText + '.</span>';
        html += '</label>';
        html += '</div>';

        // Reminders.
        html += '<div class="mcf-checkbox-group mcf-reminder-check">';
        html += '<label>';
        html += '<input type="checkbox" name="reminders" value="1" checked>';
        html += '<span>Send me a reminder on training days. You can change the time or turn this off any time.</span>';
        html += '</label>';
        html += '</div>';

        // Message.
        html += '<div class="mcf-register-message" role="alert"></div>';

        // Submit button.
        html += '<button type="submit" class="mcf-start-button">';
        html += 'Start Day 1 \u2192';
        html += '</button>';

        html += '</form>';
        html += '</div>';

        return html;
    }

    /* 11. REGISTRATION AJAX */
    $(document).on('submit.mcfRegistration', '#mcf-register-plan-form', function (e) {
        e.preventDefault();

        const form = this;
        const $form = $(form);
        const $button = $form.find('.mcf-start-button');
        const $message = $form.find('.mcf-register-message');

        // Browser validation.
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        // Get form data.
        const formData = {};
        $form.serializeArray().forEach(function (field) {
            formData[field.name] = field.value;
        });

        // Checkbox values.
        formData.age_confirmation = $form
            .find('[name="age_confirmation"]')
            .is(':checked') ? 1 : 0;

        formData.reminders = $form
            .find('[name="reminders"]')
            .is(':checked') ? 1 : 0;

        // AJAX action and nonce.
        formData.action = 'mcf_register_and_start_plan';
        formData.nonce = mcfPlanConfig.register_nonce || '';
        if (!formData.nonce) {
            $message
                .addClass('error')
                .text('Registration security nonce is missing.');
            return;
        }

        $button
            .prop('disabled', true)
            .text('Creating your account...');

        $message
            .removeClass('error success')
            .text('');

        /* REGISTRATION REQUEST */
        $.ajax({
            url: mcfPlanConfig.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function (response) {
                if (!response.success) {
                    $message
                        .addClass('error')
                        .text( response.data && response.data.message ? response.data.message : 'Unable to create your account.' );
                    $button
                        .prop('disabled', false)
                        .text('Start Day 1 \u2192');
                    return;
                }

                $message
                    .addClass('success')
                    .text( response.data.message || 'Your account has been created successfully.' );

                // Redirect after successful registration.
                if (response.data.redirect) {
                    window.location.href = response.data.redirect;
                } else {
                    $button
                        .prop('disabled', false)
                        .text('Start Day 1 \u2192');
                }
            },
            error: function (xhr) {
                console.error( 'Registration AJAX error:', xhr.responseText );

                $message
                    .addClass('error')
                    .text('Something went wrong while creating your account. Please try again.');

                $button
                    .prop('disabled', false)
                    .text('Start Day 1 \u2192');
            }
        });
    });

    /* 12. QUESTIONNAIRE STEP NAVIGATION */
    const questionnaire = document.getElementById('mcf-questionnaire');
    if (!questionnaire) {
        return;
    }

    const questions = questionnaire.querySelectorAll('.mcf-question');
    if (!questions.length) {
        return;
    }

    const totalQuestions = questions.length;
    const secondsPerQuestion = 8.5;

    let currentQuestion = 0;
    const numberElement = document.getElementById('mcf-question-number');
    const progressFill = document.getElementById('mcf-progress-fill');
    const previousButton = document.getElementById('mcf-prev-question');
    const nextButton = document.getElementById('mcf-next-question');
    const skipButton = document.getElementById('mcf-skip-question');

    if (!previousButton || !nextButton || !skipButton) {
        console.error('MCF navigation buttons are missing.');
        return;
    }

    /* SHOW QUESTION */
    function showQuestion(index, shouldScroll = true) {
        index = Math.max(0, Math.min(index, totalQuestions - 1));
        currentQuestion = index;
        clearQuestionError();
        
        // Show active question.
        questions.forEach(function (question, i) {
            question.classList.toggle('is-active', i === currentQuestion);
        });

        // Progress.
        const questionNumber = currentQuestion + 1;
        const progress = (questionNumber / totalQuestions) * 100;

        if (numberElement) {
            numberElement.textContent = 'QUESTION ' + questionNumber + ' OF ' + totalQuestions;
        }

        if (progressFill) {
            progressFill.style.width = progress + '%';
        }

        // Previous button.
        previousButton.style.display = currentQuestion === 0 ? 'none' : 'inline-block';

        // Determine question type.
        const currentStep = questions[currentQuestion];
        const isMultiSelect = currentStep.querySelector('.mcf-pill-multiselect');

        // Next button.
        if (currentQuestion === totalQuestions - 1) {
            nextButton.textContent = 'Build my plan';
            nextButton.classList.add('mcf-build-plan');
            nextButton.style.display = 'inline-block';
            nextButton.disabled = false;
        } else {
            nextButton.textContent = 'Next';
            nextButton.classList.remove('mcf-build-plan');
            nextButton.style.display = isMultiSelect ? 'inline-block' : 'none';

            // Check existing multi-select answers.
            if (isMultiSelect) {
                const field = isMultiSelect.dataset.field;
                const state = MCF.state[field];
                nextButton.disabled = !( state && Array.isArray(state.value) && state.value.length );
            } else {
                nextButton.disabled = false;
            }
        }

        // Skip button.
        skipButton.style.display = currentQuestion === totalQuestions - 1 ? 'none' : 'inline-block';
        
        // Scroll to progress bar.
        if (shouldScroll) {
            scrollScreen();
        }

        updateTimeLeft(currentQuestion);

        // Refresh questionnaire preview.
        MCF.renderPreview();
    }
    
    /* SCROLL SCREEN TO THE PROGRESSBAR */
    function scrollScreen() {
        const progressBar = document.querySelector('.path-progress');
        if (progressBar) {
            const offset = 150;
            const position = progressBar.getBoundingClientRect().top + window.pageYOffset - offset;

            window.scrollTo({
                top: position,
                behavior: 'smooth'
            });
        }
    }
    
    /* SHOW INLINE QUESTION ERROR */
    function showQuestionError(message) {
        const currentStep = questions[currentQuestion];
        if (!currentStep) return;
    
        let errorElement = currentStep.querySelector('.mcf-question-error');
    
        if (!errorElement) {
            errorElement = document.createElement('div');
            errorElement.className = 'mcf-question-error';
            errorElement.setAttribute('role', 'alert');
            errorElement.setAttribute('aria-live', 'polite');
    
            currentStep.appendChild(errorElement);
        }
    
        errorElement.textContent = message;
        errorElement.style.display = 'block';
    }
    
    /* CLEAR INLINE QUESTION ERROR */
    function clearQuestionError() {
        const currentStep = questions[currentQuestion];
        if (!currentStep) return;
    
        const errorElement = currentStep.querySelector('.mcf-question-error');
    
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }
    }
    /* VALIDATE CURRENT QUESTION */
    function validateCurrentQuestion() {
        const currentStep = questions[currentQuestion];
        if (!currentStep) return false;

        clearQuestionError();

        // Single-select pills.
        const hasSingleSelect = currentStep.querySelector('.mcf-pill');
        const singleSelect = currentStep.querySelector('.mcf-pill.active');
        if (hasSingleSelect && !singleSelect) {
            showQuestionError('Please select an option to continue.');
            return false;
        }

        // Multiselect pills.
        const hasMultiSelect = currentStep.querySelector('.mcf-pill-multiselect');
        const multiSelect = currentStep.querySelectorAll('.mcf-pill-multiselect.active');
        if (hasMultiSelect && multiSelect.length === 0) {
            showQuestionError('Please select at least one option to continue.');
            return false;
        }

        // Number inputs.
        const numberInputs = currentStep.querySelectorAll('.mcf-input');
        for (let i = 0; i < numberInputs.length; i++) {
            const input = numberInputs[i];
            const value = input.value.trim();
            const field = input.dataset.field;
            const min = input.hasAttribute('min') ? Number(input.min) : null;
            const max = input.hasAttribute('max') ? Number(input.max) : null;
            const question = input.closest('.mcf-sub-question');
            let errorElement = question ? question.querySelector('.mcf-field-error') : null;
            
            // Create inline error element if it doesn't exist.
            if (!errorElement && question) {
                errorElement = document.createElement('div');
                errorElement.className = 'mcf-field-error';
                question.appendChild(errorElement);
            }
        
            // Clear previous error.
            if (errorElement) {
                errorElement.textContent = '';
                errorElement.style.display = 'none';
            }
            input.classList.remove('mcf-invalid');
            
            let errorMessage = '';
            
            if (value === '') {
                errorMessage = 'Please enter your ' + field + ' ' + (input.placeholder || 'information') + '.';
            } else if (!Number.isFinite(Number(value)) || Number(value) <= 0) {
                errorMessage = 'Please enter a valid ' + field + '.';
            } else if ( (min !== null && Number(value) < min) || (max !== null && Number(value) > max) ) {
                if (field === 'age') {
                    errorMessage = 'Sorry, My Central Fitness plans are for adults 18 and over.';
                } else {
                    errorMessage = 'Enter a ' + field + ' from ' + min + ' to ' + max + '.';
                }
            }
            
            // Stop validation if this field is invalid.
            if (errorMessage) {
                input.classList.add('mcf-invalid');
                input.focus();
        
                if (errorElement) {
                    errorElement.textContent = errorMessage;
                    errorElement.style.display = 'block';
                }
        
                return false;
            }
                
            /*if (!input.value.trim()) {
                showQuestionError('Please enter your ' + input.dataset.field + ' ' + (input.placeholder || 'information') + '.');
                input.focus();
                return false;
            }

            if (!Number.isFinite(Number(input.value)) || Number(input.value) <= 0) {
                showQuestionError('Please enter a valid ' + input.dataset.field + '.');
                input.focus();
                return false;
            }*/
        }

        // Select inputs.
        const selects = currentStep.querySelectorAll('.mcf-select');
        for (let i = 0; i < selects.length; i++) {
            const select = selects[i];
            if (!select.value) {
                showQuestionError('Please select an option.');
                select.focus();
                //alert('Please select an option.');
                return false;
            }
        }

        return true;
    }
    
    // Clear error when user selects a pill.
    questionnaire.addEventListener('click', function (e) {
        if (e.target.closest('.mcf-pill') || e.target.closest('.mcf-pill-multiselect')) {
            clearQuestionError();
        }
    });
    
    // Clear error when user changes an input.
    questionnaire.addEventListener('input', function (e) {
        if (e.target.matches('.mcf-input, .mcf-select')) {
            clearQuestionError();
        }
    });
    
    questionnaire.addEventListener('change', function (e) {
        if (e.target.matches('.mcf-input, .mcf-select')) {
            clearQuestionError();
        }
    });

    /* UPDATE TIME LEFT */
    function updateTimeLeft(index) {
        const remainingQuestions = totalQuestions - index;
        const secondsLeft = Math.ceil(remainingQuestions * secondsPerQuestion);
        const timeElement = document.querySelector('.time-left');

        if (timeElement) {
            timeElement.textContent = 'About ' + secondsLeft + ' seconds left';
        }
    }

    /* NEXT BUTTON */
    nextButton.addEventListener('click', function (e) {
        // Final question.
        if (currentQuestion === totalQuestions - 1) {
            if (!validateCurrentQuestion()) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }

            /*
             * The .mcf-build-plan jQuery handler will now
             * calculate calories and submit the AJAX request.
             */
            return;
        }

        // Validate current question before continuing.
        if (!validateCurrentQuestion()) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }

        showQuestion(currentQuestion + 1, true);
    });

    /* SKIP BUTTON */
    skipButton.addEventListener('click', function () {
        const currentStep = questions[currentQuestion];
        if (!currentStep) return;

        // Find pills.
        let pills = currentStep.querySelectorAll('.mcf-pill');
        const isMultiSelect = pills.length === 0;
        if (isMultiSelect) {
            pills = currentStep.querySelectorAll('.mcf-pill-multiselect');
        }

        if (pills.length > 0) {
            const field = pills[0].dataset.field;
            // Keep matrix recommendations for these fields.
            const isRecommendedField = ['days', 'duration', 'plan_length'].includes(field);
            const defaultValue = isRecommendedField ? MCF.state[field].value : (MCF.config[field] ? MCF.config[field].default : null);
            //const defaultValue = MCF.config[field] ? MCF.config[field].default : null;
            
            // Find default option.
            const targetPill = Array.from(pills).find(function (pill) {
                return pill.dataset.value === String(defaultValue);
            });

            if (targetPill) {
                // Clear previous selections.
                pills.forEach(function (pill) {
                    pill.classList.remove('active');
                });
                targetPill.classList.add('active');

                // Update state.
                if (isMultiSelect) {
                    MCF.state[field].value = [targetPill.dataset.value];
                    MCF.state[field].allergyID = targetPill.dataset.termId ? [targetPill.dataset.termId] : [];
                } else {
                    MCF.state[field].value = targetPill.dataset.value;
                }
                MCF.state[field].label = targetPill.dataset.label || targetPill.textContent.trim();

                // Preserve IDs.
                if (field === 'goal') {
                    MCF.state[field].goalID = targetPill.dataset.goalId;
                }
                if (field === 'dietary_requirements') {
                    MCF.state[field].dietaryID = targetPill.dataset.termId;
                }
                
                if (field === 'goal' || field === 'experience' || field === 'days') {
                    applyCombinedRecommendations(field);
                }

                MCF.renderPreview();
            }
        }

        // Continue.
        showQuestion(currentQuestion + 1, true);
    });

    /* PREVIOUS BUTTON */
    previousButton.addEventListener('click', function () {
        if (currentQuestion > 0) {
            showQuestion(currentQuestion - 1, true);
        }
    });

    /* AUTOMATIC ADVANCE FOR SINGLE-SELECT PILLS */
    questionnaire.addEventListener('click', function (e) {
        const pill = e.target.closest('.mcf-pill');
        if (!pill || !questionnaire.contains(pill)) return;
    
        const currentStep = questions[currentQuestion];
        if (!currentStep || !currentStep.contains(pill)) return;
    
        // Never automatically advance from the final question.
        if (currentQuestion >= totalQuestions - 1) return;
        setTimeout(function () {
            // Make sure we are still on the same question.
            if (!currentStep.classList.contains('is-active')) return;
    
            // Never advance beyond the final question.
            if (currentQuestion >= totalQuestions - 1) return;
    
            // Validate and move directly to the next question.
            // Do NOT call nextButton.click() here.
            if (!validateCurrentQuestion()) return;
    
            showQuestion(currentQuestion + 1, true);
    
        }, 150);
    
    });

    /* EDIT BUTTON */
    questionnaire.addEventListener('click', function (e) {
        const editButton = e.target.closest('.mcf-edit-button');
        if (!editButton) return;

        const field = editButton.dataset.editField;
        if (!field) return;

        // Find question containing field.
        const targetIndex = Array.from(questions).findIndex(function (question) {
            return question.querySelector('[data-field="' + field + '"]');
        });
        if (targetIndex === -1) return;

        // Navigate to question.
        showQuestion(targetIndex, true);

        // Update URL without page reload.
        /*const url = new URL(window.location.href);
        url.hash = 'question-' + (targetIndex + 1);
        window.history.pushState(
            { question: targetIndex + 1 },
            '',
            url
        );*/
    });

    /* INITIAL QUESTION */
    showQuestion(0, false);

});
