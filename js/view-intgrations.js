jQuery(document).ready(function ($) {
  // Edit Integration
  $(document).on("click", ".edit-integration", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var description = row.find(".description");

    // Make description editable
    var currentText = description.text().trim();
    description.html("<textarea>" + currentText + "</textarea>");

    // Hide edit button and show save button
    $(this).hide();
    row
      .find(".actions")
      .append('<a href="#" class="save-integration">Save</a>');
  });

  // Save Integration
  $(document).on("click", ".save-integration", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = row.data("id");
    var newDescription = row.find(".description textarea").val();

    // Send updated data via AJAX
    $.post(
      apigenie_ajax_object.ajax_url,
      {
        action: "apigenie_update_integration_description",
        id: id,
        description: newDescription,
      },
      function (response) {
        if (response.success) {
          // Update the description in the table and revert back to static text
          row.find(".description").text(newDescription);
          row.find(".save-integration").remove();
          row.find(".edit-integration").show();
        } else {
          alert("An error occurred while saving the integration.");
        }
      }
    );
  });

  // Publish Integration
  $(document).on("click", ".publish-integration", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = row.data("id");

    $.post(
      apigenie_ajax_object.ajax_url,
      {
        action: "apigenie_publish_integration",
        id: id,
      },
      function (response) {
        if (response.success) {
          row
            .find(".description textarea")
            .replaceWith(row.find(".description textarea").val());
          row.find(".publish-integration").hide();
          row
            .find(".actions")
            .prepend('<a href="#" class="edit-integration">Edit</a>');
        } else {
          alert("An error occurred while publishing the integration.");
        }
      }
    );
  });

  // Delete Integration
  $(document).on("click", ".delete-integration", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = row.data("id");

    if (confirm("Are you sure you want to delete this integration?")) {
      $.post(
        apigenie_ajax_object.ajax_url,
        {
          action: "apigenie_delete_integration",
          id: id,
        },
        function (response) {
          if (response.success) {
            row.remove();
          } else {
            alert("An error occurred while deleting the integration.");
          }
        }
      );
    }
  });
});
