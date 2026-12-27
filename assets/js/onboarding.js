/**
 * Unstoppable Distance Rate Shipping - Onboarding JavaScript
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

(function($) {
    'use strict';

    var UDRSOnboarding = {

        currentStep: 1,
        totalSteps: 5,

        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            // Start wizard button
            $(document).on('click', '.udrs-start-wizard', this.openWizard.bind(this));

            // Dismiss wizard
            $(document).on('click', '.udrs-dismiss-wizard', this.dismissWizard.bind(this));

            // Modal close button
            $(document).on('click', '.udrs-modal-close', this.closeWizard.bind(this));

            // Modal overlay click
            $(document).on('click', '.udrs-modal-overlay', this.closeWizard.bind(this));

            // Navigation buttons
            $(document).on('click', '.udrs-wizard-next', this.nextStep.bind(this));
            $(document).on('click', '.udrs-wizard-prev', this.prevStep.bind(this));

            // Finish button
            $(document).on('click', '.udrs-wizard-finish', this.completeWizard.bind(this));

            // Keyboard navigation
            $(document).on('keydown', this.handleKeydown.bind(this));

            // Dismiss notice via WordPress default X button
            $(document).on('click', '.udrs-welcome-notice .notice-dismiss', this.dismissWizard.bind(this));
        },

        /**
         * Open the wizard modal
         */
        openWizard: function(e) {
            if (e) {
                e.preventDefault();
            }

            this.currentStep = 1;
            this.updateStep();
            $('#udrs-setup-wizard-modal').fadeIn(200);
            $('body').css('overflow', 'hidden');
        },

        /**
         * Close the wizard modal
         */
        closeWizard: function(e) {
            if (e) {
                e.preventDefault();
            }

            $('#udrs-setup-wizard-modal').fadeOut(200);
            $('body').css('overflow', '');
        },

        /**
         * Dismiss the wizard and notice
         */
        dismissWizard: function(e) {
            if (e) {
                e.preventDefault();
            }

            var self = this;

            $.ajax({
                url: udrs_onboarding.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_dismiss_onboarding',
                    nonce: udrs_onboarding.nonce
                },
                success: function() {
                    $('.udrs-welcome-notice').fadeOut(200, function() {
                        $(this).remove();
                    });
                    self.closeWizard();
                }
            });
        },

        /**
         * Complete the wizard
         */
        completeWizard: function(e) {
            $.ajax({
                url: udrs_onboarding.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_complete_onboarding',
                    nonce: udrs_onboarding.nonce
                },
                success: function() {
                    // Let the link navigate naturally
                    $('.udrs-welcome-notice').remove();
                }
            });
        },

        /**
         * Go to next step
         */
        nextStep: function(e) {
            if (e) {
                e.preventDefault();
            }

            if (this.currentStep < this.totalSteps) {
                this.currentStep++;
                this.updateStep();
            }
        },

        /**
         * Go to previous step
         */
        prevStep: function(e) {
            if (e) {
                e.preventDefault();
            }

            if (this.currentStep > 1) {
                this.currentStep--;
                this.updateStep();
            }
        },

        /**
         * Update the UI for current step
         */
        updateStep: function() {
            var self = this;

            // Update step visibility
            $('.udrs-wizard-step').removeClass('active');
            $('.udrs-wizard-step[data-step="' + this.currentStep + '"]').addClass('active');

            // Update progress bar
            var progress = (this.currentStep / this.totalSteps) * 100;
            $('.udrs-progress-fill').css('width', progress + '%');
            $('.udrs-progress-text').text(
                udrs_onboarding.i18n.step + ' ' + this.currentStep + ' ' + 
                udrs_onboarding.i18n.of + ' ' + this.totalSteps
            );

            // Update navigation buttons
            if (this.currentStep === 1) {
                $('.udrs-wizard-prev').hide();
            } else {
                $('.udrs-wizard-prev').show();
            }

            if (this.currentStep === this.totalSteps) {
                $('.udrs-wizard-next').hide();
                $('.udrs-wizard-finish').show();
            } else {
                $('.udrs-wizard-next').show();
                $('.udrs-wizard-finish').hide();
            }

            // Scroll to top of modal body
            $('.udrs-modal-body').scrollTop(0);
        },

        /**
         * Handle keyboard navigation
         */
        handleKeydown: function(e) {
            // Only if modal is visible
            if (!$('#udrs-setup-wizard-modal').is(':visible')) {
                return;
            }

            switch (e.keyCode) {
                case 27: // Escape
                    this.closeWizard(e);
                    break;
                case 37: // Left arrow
                    this.prevStep(e);
                    break;
                case 39: // Right arrow
                    if (this.currentStep < this.totalSteps) {
                        this.nextStep(e);
                    }
                    break;
            }
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        UDRSOnboarding.init();
    });

})(jQuery);
