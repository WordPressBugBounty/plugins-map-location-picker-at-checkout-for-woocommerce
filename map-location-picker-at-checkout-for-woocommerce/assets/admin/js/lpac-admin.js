(function ($) {
  "use strict";

  /**
   * All of the code for your admin-facing JavaScript source
   * should reside in this file.
   *
   * Note: It has been assumed you will write jQuery code here, so the
   * $ function reference has been prepared for usage within the scope
   * of this function.
   *
   * This enables you to define handlers, for when the DOM is ready:
   *
   * $(function() {
   *
   * });
   *
   * When the window is loaded:
   *
   * $( window ).load(function() {
   *
   * });
   *
   * ...and/or other possibilities.
   *
   * Ideally, it is not considered best practise to attach more than a
   * single DOM-ready or window-load handler for a particular page.
   * Although scripts in the WordPress core, Plugins and Themes may be
   * practising this, we should strive to set a better example in our own work.
   */

  $(function () {
    $("table#lpac-rules tbody").sortable({
      update: function (event, ui) {
        $("#lpac-rules-saving-success").hide();
        $("#lpac-rules-saving-failed").hide();
        $("#lpac-rules-saving").show();
        const order = $(this).sortable("toArray", { attribute: "data-id" });
        const nonce = $("#lpac-rules-order-nonce").val();

        wp.ajax
          .post("lpac_map_visibility_rules_order", {
            rulesOrder: order,
            nonce: nonce,
          })
          .done(function (response) {
            $("#lpac-rules-saving").hide();
            $("#lpac-rules-saving-failed").hide();
            $("#lpac-rules-saving-success").show().delay(1000).fadeOut("slow");

            // console.log(response);
          })
          .fail(function (response) {
            $("#lpac-rules-saving").hide();
            $("#lpac-rules-saving-success").hide();
            $("#lpac-rules-saving-failed").show();
            // console.log(response);
          });
      },
    });

    /**
     * Hide the save button on the Export tab.
     */
    function hideSaveButtonOnExportTab() {
      const queryString = window.location.search;
      const urlParams = new URLSearchParams(queryString);
      if (urlParams.get("section") === "export") {
        $(".submit").hide();
      }
    }
    // hideSaveButtonOnExportTab();

    /**
     * Check if the Google Maps API Key has been entered on the settings page.
     */
    function checkAPIKeyPresence() {
      const field = $("#lpac_google_maps_api_key");

      if (field.length < 1) {
        return;
      }

      if (field.val().length > 10) {
        return;
      }

      field.css("box-shadow", "1px 1px 10px 5px red");
    }
    checkAPIKeyPresence();

    /**
     * Toggle "Add Map Link to Order Emails?" on Generals Settings page.
     */
    function toggleMapLinkOrderEmailOptions() {
      const addToEmail = $("#lpac_enable_delivery_map_link_in_email");

      if (!addToEmail) {
        return;
      }

      const addToEmailChecked = addToEmail.is(":checked");
      const linkType = $("#lpac_email_delivery_map_link_type");
      const linkLocation = $("#lpac_email_delivery_map_link_location");
      const linkText = $("#lpac_email_delivery_map_link_text");
      const selectedEmails = $("#lpac_email_delivery_map_emails");

      // Hide suboptions if feature disabled
      if (!addToEmailChecked) {
        linkType.closest("tr").hide();
        linkLocation.closest("tr").hide();
        linkText.closest("tr").hide();
        selectedEmails.closest("tr").hide();
      }

      addToEmail.on("click", () => {
        if (addToEmail.is(":checked")) {
          linkType.closest("tr").show();
          linkLocation.closest("tr").show();
          linkText.closest("tr").show();
          selectedEmails.closest("tr").show();
        } else {
          linkType.closest("tr").hide();
          linkLocation.closest("tr").hide();
          linkText.closest("tr").hide();
          selectedEmails.closest("tr").hide();
        }
      });
    }

    /**
     * Show the Places Autocomplete options on the General settings page only while the feature is enabled.
     *
     * The notice text also depends on "Force use of Autocomplete feature", so both checkboxes are handled together.
     * Some of the options are only on the page for PRO, or for sites installed before or after 1.11.0.
     */
    function togglePlacesAutoCompleteOptions() {
      const placesAutoComplete = $("#lpac_enable_places_autocomplete");

      if (placesAutoComplete.length < 1) {
        return;
      }

      const placesAutoCompleteForced = $("#lpac_force_places_autocomplete");
      const noticeText = $("#lpac_force_places_autocomplete_notice_text");
      const options = $(
        [
          "#lpac_use_new_places_autocomplete_api",
          "#lpac_places_autocomplete_field_label",
          "#lpac_force_places_autocomplete",
          "#lpac_places_autocomplete_fields",
          "#lpac_places_autocomplete_hide_map",
          "#lpac_places_autocomplete_searchbox_in_map",
          "select[name^=lpac_places_autocomplete_country_restrictions]",
          "#lpac_places_autocomplete_type",
        ].join(",")
      );

      /**
       * Match the visible rows to the state of the two checkboxes.
       */
      function updateVisibility() {
        const enabled = placesAutoComplete.is(":checked");
        const forced = placesAutoCompleteForced.is(":checked");

        options.closest("tr").toggle(enabled);
        noticeText.closest("tr").toggle(enabled && forced);
      }

      placesAutoComplete.on("change", updateVisibility);
      placesAutoCompleteForced.on("change", updateVisibility);
      updateVisibility();
    }

    /**
     * Set a dummy image for Shipping Regions feature.
     */
    function setPlottedOrdersDummyMapImage() {
      const queryString = window.location.search;
      const urlParams = new URLSearchParams(queryString);
      if (urlParams.get("section") !== "export") {
        return;
      }

      const mapDiv = $(".lpac-map");

      if (mapDiv && mapDiv.children().length == 0) {
        mapDiv.css(
          "background-image",
          `url( ${lpacAssetsFolderPath}img/plotted-orders-map-sample.png )`
        );
        mapDiv.css("background-size", "contain");
        mapDiv.css("background-repeat", "no-repeat");
        mapDiv.addClass("dummy-map");
      }
    }

    /**
     * Set a dummy image for Shipping Regions feature.
     */
    function setShippingRegionsDummyMapImage() {
      const queryString = window.location.search;
      const urlParams = new URLSearchParams(queryString);
      if (urlParams.get("section") !== "shipping") {
        return;
      }

      const mapDiv = $(".lpac-map");

      if (mapDiv && mapDiv.children().length == 0) {
        mapDiv.css(
          "background-image",
          `url( ${lpacAssetsFolderPath}img/shipping-regions-map-sample.png )`
        );
        mapDiv.css("background-size", "contain");
        mapDiv.css("background-repeat", "no-repeat");
        mapDiv.addClass("dummy-map");
      }
    }

    toggleMapLinkOrderEmailOptions();
    togglePlacesAutoCompleteOptions();
    setPlottedOrdersDummyMapImage();
    setShippingRegionsDummyMapImage();
  });
})(jQuery);
