jQuery(document).ready(function ($) {
  // Edit button click event
  $(".edit-connector").on("click", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = $(this).data("id");
    var name = row.find("td:nth-child(2)").text();
    var image = row.find("td:nth-child(3) img").attr("src");
    var description = row.find("td:nth-child(4)").text();

    row
      .find("td:nth-child(2)")
      .html('<input type="text" value="' + name + '" style="width: 100%;" />');
    row
      .find("td:nth-child(3)")
      .html(
        '<img src="' +
          image +
          '" alt="' +
          name +
          '" id="connector-image-preview" style="width: 100px; height: auto; display: block;" /><input type="file" name="new_image" id="new-image-input" />'
      );
    row
      .find("td:nth-child(4)")
      .html("<textarea>" + description + "</textarea>");

    $(this)
      .hide()
      .after(
        '<a href="#" class="save-connector" data-id="' + id + '">Save</a>'
      );

    $("#new-image-input").on("change", function () {
      var file = this.files[0];
      if (file) {
        var reader = new FileReader();
        reader.onload = function (e) {
          $("#connector-image-preview").attr("src", e.target.result);
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // Save button click event
  $(document).on("click", ".save-connector", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = $(this).data("id");
    var name = row.find("td:nth-child(2) input").val();
    var image = row.find("td:nth-child(3) input[name='new_image']")[0].files[0];
    var description = row.find("td:nth-child(4) textarea").val();

    var formData = new FormData();
    formData.append("action", "apigenie_update_connector");
    formData.append("id", id);
    formData.append("name", name);
    formData.append("description", description);
    if (image) {
      formData.append("new_image", image);
    }

    $.ajax({
      url: apigenie_ajax_object.ajax_url,
      type: "POST",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        if (response.success) {
          row.find("td:nth-child(2)").text(name);
          if (response.data.new_image_url) {
            row
              .find("td:nth-child(3)")
              .html(
                '<img src="' +
                  response.data.new_image_url +
                  '" alt="' +
                  name +
                  '" style="width: 100px; height: auto;">'
              );
          }
          row.find("td:nth-child(4)").text(description);
          row.find(".save-connector").remove();
          row.find(".edit-connector").show();
        } else {
          alert("An error occurred while saving the connector.");
        }
      },
    });
  });

  // Delete connector
  $(document).on("click", ".delete-connector", function (e) {
    e.preventDefault();
    var connectorId = $(this).data("id");
    console.log("url: ", apigenie_ajax_object.ajax_url);
    if (confirm("Are you sure you want to delete this connector?")) {
      $.post(
        apigenie_ajax_object.ajax_url,
        {
          action: "apigenie_delete_connector",
          id: connectorId,
        },
        function (response) {
          if (response.success) {
            location.reload();
          } else {
            alert("An error occurred while deleting the connector.");
          }
        }
      );
    }
  });

  // Edit Integration
  $(".edit-integration").on("click", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var descriptionCell = row.find(".column-description");
    var currentDescription = descriptionCell.text().trim();

    descriptionCell.html("<textarea>" + currentDescription + "</textarea>");

    $(this).hide();
    row
      .find(".actions a.delete-integration")
      .before(
        '<a href="#" class="save-integration" data-id="' +
          row.data("id") +
          '">Save</a>'
      );
  });

  // Save Integration
  $(document).on("click", ".save-integration", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = row.data("id");
    var newDescription = row.find(".description textarea").val();

    $.post(
      apigenie_ajax_object.ajax_url,
      {
        action: "apigenie_update_integration",
        id: id,
        description: newDescription,
      },
      function (response) {
        if (response.success) {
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
    console.log("publish integration started: " + id);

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
            .prepend(
              '<a href="#" class="edit-integration" data-id="' +
                id +
                '">Edit</a>'
            );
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
    var integrationId = row.data("id");
    console.log("Deleting integrating: ", integrationId);
    console.log("url: ", apigenie_ajax_object.ajax_url);
    if (confirm("Are you sure you want to delete this integration?")) {
      $.post(
        apigenie_ajax_object.ajax_url,
        {
          action: "apigenie_delete_integration",
          id: integrationId,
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
