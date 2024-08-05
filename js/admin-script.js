jQuery(document).ready(function ($) {
  $(".edit-connector").on("click", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = $(this).data("id");
    var name = row.find("td:nth-child(2)").text();
    var image = row.find("td:nth-child(3) img").attr("src");
    var description = row.find("td:nth-child(4)").text();

    row
      .find("td:nth-child(2)")
      .html('<input type="text" value="' + name + '" />');
    row
      .find("td:nth-child(3)")
      .html('<input type="text" value="' + image + '" />');
    row
      .find("td:nth-child(4)")
      .html("<textarea>" + description + "</textarea>");
    $(this)
      .hide()
      .after(
        '<a href="#" class="save-connector" data-id="' + id + '">Save</a>'
      );
  });

  $(document).on("click", ".save-connector", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = $(this).data("id");
    var name = row.find("td:nth-child(2) input").val();
    var image = row.find("td:nth-child(3) input").val();
    var description = row.find("td:nth-child(4) textarea").val();

    $.post(
      apigenie_ajax_object.ajax_url,
      {
        action: "apigenie_update_connector",
        id: id,
        name: name,
        image: image,
        description: description,
      },
      function (response) {
        if (response.success) {
          row.find("td:nth-child(2)").text(name);
          row
            .find("td:nth-child(3)")
            .html(
              '<img src="' +
                image +
                '" alt="' +
                name +
                '" style="width: 100px; height: auto;">'
            );
          row.find("td:nth-child(4)").text(description);
          row.find(".save-connector").remove();
          row.find(".edit-connector").show();
        } else {
          alert("An error occurred while saving the connector.");
        }
      }
    );
  });

  $(".save-integration").on("click", function (e) {
    e.preventDefault();

    var row = $(this).closest("tr");
    var id = $(this).data("id");
    var description = row.find("textarea").val();

    $.post(
      apigenie_ajax_object.ajax_url,
      {
        action: "apigenie_update_integration_description",
        id: id,
        description: description,
      },
      function (response) {
        if (response.success) {
          alert("Integration description updated successfully!");
        } else {
          alert("An error occurred while updating the description.");
        }
      }
    );
  });
});
