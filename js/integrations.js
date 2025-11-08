jQuery(document).ready(function ($) {
  function fetchIntegrations(page) {
    var searchName = $("#search_name").val();
    var filterStatus = $("#filter_status").val();

    $.ajax({
      url: ajaxurl,
      method: "GET",
      data: {
        action: "fetch_integrations",
        search_name: searchName,
        filter_status: filterStatus,
        paged: page,
      },
      success: function (response) {
        var data = JSON.parse(response);
        $("#integration-list").html(data.integrations_html);
        $("#integrations_pagination").html(data.integrations_pagination_html);
      },
    });
  }

  $("#search_name, #filter_status").on("input change", function () {
    fetchIntegrations(1);
  });

  $("#integrations_pagination").on("click", "a", function (e) {
    e.preventDefault();
    var page = $(this).data("page");
    fetchIntegrations(page);
  });

  // Initial load
  fetchIntegrations(1);

  // Edit Integration
  $(document).on("click", ".edit-integration", function (e) {
    e.preventDefault();
    var row = $(this).closest("tr");
    var descriptionCell = row.find(".column-description");
    currentDescription = descriptionCell.text().trim();

    descriptionCell.html(
      '<textarea class="description-textarea">' +
        currentDescription +
        "</textarea>"
    );

    $(this)
      .text("Save")
      .removeClass("edit-integration")
      .addClass("save-integration");
    row
      .find(".unpublish-integration")
      .text("Cancel")
      .removeClass("unpublish-integration")
      .addClass("cancel-edit");
  });

  // Save Integration
  $(document).on("click", ".save-integration", function (e) {
    e.preventDefault();
    var row = $(this).closest("tr");
    var integrationId = $(this).data("id");
    var description = row.find(".description-textarea").val();

    $.ajax({
      url: ajaxurl,
      method: "POST",
      data: {
        action: "apigenie_update_integration",
        id: integrationId,
        description: description,
      },
      success: function (response) {
        if (response.success) {
          var currentPage = $("#integrations_pagination .current").data("page");
          fetchIntegrations(currentPage); // Reload table after update
        } else {
          alert("Failed to save integration.");
        }
      },
    });
  });

  // Cancel Edit
  $(document).on("click", ".cancel-edit", function (e) {
    e.preventDefault();
    var currentPage = $("#integrations_pagination .current").data("page");
    fetchIntegrations(currentPage); // Reload table to cancel editing
  });

  // Unpublish Integration
  $(document).on("click", ".unpublish-integration", function (e) {
    e.preventDefault();
    var integrationId = $(this).data("id");

    $.ajax({
      url: ajaxurl,
      method: "POST",
      data: {
        action: "apigenie_unpublish_integration",
        id: integrationId,
      },
      success: function (response) {
        if (response.success) {
          var currentPage = $("#integrations_pagination .current").data("page");
          fetchIntegrations(currentPage); // Reload table after unpublishing
        } else {
          alert("Failed to unpublish integration.");
        }
      },
    });
  });

  // Publish Integration
  $(document).on("click", ".publish-integration", function (e) {
    e.preventDefault();
    var integrationId = $(this).data("id");

    $.ajax({
      url: ajaxurl,
      method: "POST",
      data: {
        action: "apigenie_publish_integration",
        id: integrationId,
      },
      success: function (response) {
        if (response.success) {
          var currentPage = $("#integrations_pagination .current").data("page");
          fetchIntegrations(currentPage); // Reload table after publishing
        } else {
          alert("Failed to publish integration.");
        }
      },
    });
  });

  // Delete Integration
  $(document).on("click", ".delete-integration", function (e) {
    e.preventDefault();
    if (!confirm("Are you sure you want to delete this integration?")) {
      return;
    }

    var integrationId = $(this).data("id");

    $.ajax({
      url: ajaxurl,
      method: "POST",
      data: {
        action: "apigenie_delete_integration",
        id: integrationId,
      },
      success: function (response) {
        if (response.success) {
          var currentPage = $("#integrations_pagination .current").data("page");
          fetchIntegrations(currentPage); // Reload table after deletion
        } else {
          alert("Failed to delete integration.");
        }
      },
    });
  });
});
