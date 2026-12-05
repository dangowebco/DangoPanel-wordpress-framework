/**
 * DWCO Settings Framework — admin scripts.
 *
 * @package DWCOFramework
 */

/* global jQuery, dwcoSettings, Pickr, jalaliDatepicker, wp */

jQuery(document).ready(function ($) {
  "use strict";

  // ==================== UTILITIES ====================

  function showToast(message, type) {
    type = type || "info";
    var toast = $('<div class="dwco-toast show ' + type + '">' + message + "</div>");
    $("body").append(toast);
    setTimeout(function () {
      toast.removeClass("show");
      setTimeout(function () {
        toast.remove();
      }, 300);
    }, 3000);
  }

  function setButtonLoading($button) {
    $button.addClass("dwco-loading").prop("disabled", true);
  }

  function resetButton($button) {
    $button.removeClass("dwco-loading").prop("disabled", false);
  }

  function escAttr(text) {
    return String(text)
      .replace(/&/g, "&amp;")
      .replace(/"/g, "&quot;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;");
  }

  function escHtml(text) {
    var map = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" };
    return String(text).replace(/[&<>"']/g, function (m) {
      return map[m];
    });
  }

  var hasUnsavedChanges = false;

  // ==================== TAB SWITCHING ====================

  function switchToTab(tabId, updateHash) {
    updateHash = updateHash !== false;
    var targetId = "dwco-" + tabId;
    $(".dwco-nav li").removeClass("dwco-nav-active dwco-nav-open");
    $(".dwco-tab-content").removeClass("dwco-tab-active");
    var $link = $('[data-id="' + targetId + '"]');
    if (!$link.length) return;
    $link.closest("li").addClass("dwco-nav-active");
    $link.parents(".dwco-nav-parent").addClass("dwco-nav-active dwco-nav-open");
    $("#" + targetId).addClass("dwco-tab-active");
    if (updateHash && history.pushState) {
      var newHash = "#" + tabId;
      if (window.location.hash !== newHash) {
        history.pushState(null, null, newHash);
      }
    }
  }

  function getTabFromHash() {
    var hash = window.location.hash;
    if (hash && hash.length > 1) {
      var tabId = hash.substring(1);
      if ($("#dwco-" + tabId).length) return tabId;
    }
    return null;
  }

  $(".dwco-nav-link").on("click", function (e) {
    var $link = $(this);
    var $li = $link.closest("li");
    var targetId = $link.data("id");
    if (targetId) {
      e.preventDefault();
      switchToTab(targetId.replace("dwco-", ""));
      $("#dwco-search-input").val("");
      $("[data-searchable-field]").show();
      $(".dwco-divider").show();
      setTimeout(function () {
        initColorPickers();
      }, 100);
      return;
    }
    if ($li.hasClass("dwco-nav-parent")) {
      e.preventDefault();
      $(".dwco-nav > li.dwco-nav-parent").not($li).removeClass("dwco-nav-open");
      $li.toggleClass("dwco-nav-open");
      if ($li.hasClass("dwco-nav-open") && !$li.hasClass("dwco-nav-active")) {
        var $firstSub = $li.find(".dwco-nav-sub .dwco-nav-link[data-id]").first();
        if ($firstSub.length) $firstSub.trigger("click");
      }
    }
  });

  var hashTab = getTabFromHash();
  if (hashTab) {
    switchToTab(hashTab, false);
  } else {
    var $firstTabLink = $(".dwco-nav-link[data-id]").first();
    if ($firstTabLink.length) $firstTabLink.trigger("click");
  }

  $(window).on("popstate", function () {
    var hashTab = getTabFromHash();
    if (hashTab) switchToTab(hashTab, false);
  });

  // ==================== SEARCH ====================

  $("#dwco-search-input").on("keyup", function () {
    var searchText = $(this).val().toLowerCase();
    var $allFields = $("[data-searchable-field]");
    var $allDividers = $(".dwco-divider");
    if (searchText.length > 0) {
      $allFields.hide();
      $allDividers.hide();
      var $foundFields = [];
      $allFields.each(function () {
        if ($(this).text().toLowerCase().indexOf(searchText) !== -1) {
          $foundFields.push($(this));
        }
      });
      if ($foundFields.length > 0) {
        $foundFields.forEach(function ($field) {
          $field.show();
          var $prevDivider = $field.prev(".dwco-divider");
          if ($prevDivider.length) $prevDivider.show();
          var $nextDivider = $field.next(".dwco-divider");
          if ($nextDivider.length) $nextDivider.show();
        });
        var firstMatchTabId = $foundFields[0].closest(".dwco-tab-content").attr("id");
        if (firstMatchTabId) switchToTab(firstMatchTabId.replace("dwco-", ""));
      }
    } else {
      $allFields.show();
      $allDividers.show();
    }
  });

  // ==================== DARK MODE ====================

  var $darkModeToggle = $("#dwco-dark-mode-toggle");
  var $body = $("body");
  if (localStorage.getItem("dwco-darkMode") === "true") {
    $darkModeToggle.prop("checked", true);
    $body.addClass("dwco-dark-mode-active");
  }
  $darkModeToggle.on("change", function () {
    if (this.checked) {
      $body.addClass("dwco-dark-mode-active");
      localStorage.setItem("dwco-darkMode", "true");
    } else {
      $body.removeClass("dwco-dark-mode-active");
      localStorage.setItem("dwco-darkMode", "false");
    }
  });

  // ==================== COLLAPSE MENU ====================

  var $toggleTabsBtn = $("#dwco-toggle-tabs-btn");
  if (localStorage.getItem("dwco-tabsCollapsed") === "true") {
    $body.addClass("dwco-tabs-collapsed");
  }
  $toggleTabsBtn.on("click", function () {
    $body.toggleClass("dwco-tabs-collapsed");
    localStorage.setItem("dwco-tabsCollapsed", $body.hasClass("dwco-tabs-collapsed"));
  });

  // ==================== AJAX SAVE ====================

  $("#dwco-settings-form").on("submit", function (e) {
    e.preventDefault();
    var $form = $(this);
    var $saveButton = $form.find(".dwco-save-button");
    $(".dwco-field-error").remove();
    $(".dwco-field.has-error").removeClass("has-error");
    var formData = $form.serialize();
    setButtonLoading($saveButton);
    $.ajax({
      url: dwcoSettings.ajax_url,
      method: "POST",
      data: {
        action: dwcoSettings.saveAction,
        data: formData,
        nonce: dwcoSettings.saveNonce,
      },
      success: function (response) {
        if (response.success) {
          hasUnsavedChanges = false;
          showToast(response.data.message || dwcoSettings.messages.saved, "success");
        } else {
          if (response.data.errors && response.data.errors.length > 0) {
            var errors = response.data.errors;
            showToast(errors[0].message, "error");
            var optionName = dwcoSettings.optionName || "settings";
            errors.forEach(function (error) {
              var $field = $('[name="' + optionName + "[" + error.field + ']"]');
              if (!$field.length) {
                $field = $('[name="' + optionName + "[" + error.field + '][]"]');
              }
              if ($field.length) {
                var $wrapper = $field.closest(".dwco-field");
                if ($wrapper.length) {
                  $wrapper.addClass("has-error");
                  $wrapper
                    .find(".dwco-control")
                    .append('<span class="dwco-field-error">' + error.message + "</span>");
                }
              }
            });
            var $firstError = $(".dwco-field.has-error").first();
            if ($firstError.length) {
              $("html, body").animate({ scrollTop: $firstError.offset().top - 150 }, 300);
              $firstError.find("input, textarea, select").first().focus();
            }
          } else {
            showToast(response.data.message || dwcoSettings.messages.error, "error");
          }
        }
      },
      error: function () {
        showToast(dwcoSettings.messages.error, "error");
      },
      complete: function () {
        resetButton($saveButton);
      },
    });
  });

  // ==================== ICON PICKER MODAL ====================

  var dwcoActiveIconField = null;

  window.dwcoOpenModal = function (modalId, iconFieldSelector) {
    if (iconFieldSelector) {
      dwcoActiveIconField = $(iconFieldSelector);
      if (!dwcoActiveIconField.hasClass("dwco-icon-field")) {
        dwcoActiveIconField = dwcoActiveIconField.closest(".dwco-icon-field");
      }
    } else {
      dwcoActiveIconField = null;
    }
    $("#" + modalId).addClass("dwco-modal-open");
  };

  window.dwcoCloseModal = function (modalId) {
    $("#" + modalId).removeClass("dwco-modal-open");
  };

  $(document).on("click", ".dwco-modal-overlay", function (e) {
    if ($(e.target).hasClass("dwco-modal-overlay")) {
      $(this).removeClass("dwco-modal-open");
    }
  });
  $(document).on("click", ".dwco-modal-close", function () {
    $(this).closest(".dwco-modal-overlay").removeClass("dwco-modal-open");
  });
  $(document).on("keydown", function (e) {
    if (e.key === "Escape") {
      $(".dwco-modal-overlay.dwco-modal-open").removeClass("dwco-modal-open");
    }
  });

  // ==================== ICON LIBRARY (from DOM) ====================

  var dwcoAllIcons = {};
  $(".dwco-icon-item").each(function () {
    var $item = $(this);
    var iconName = $item.data("icon");
    var $clone = $item.clone();
    $clone.find(".dwco-icon-name").remove();
    dwcoAllIcons[iconName] = $clone.html().trim();
  });

  function getIconHtml(name, fallbackSvg) {
    if (dwcoAllIcons && dwcoAllIcons[name]) {
      return dwcoAllIcons[name];
    }
    return fallbackSvg || "";
  }

  window.clearIcon = function (fieldSelector) {
    var $field = $(fieldSelector);
    if (!$field.length) return;
    if ($field.hasClass("dwco-icon-preview")) {
      $field = $field.closest(".dwco-icon-field");
    }
    $field.find(".dwco-icon-preview").html("");
    $field.find(".dwco-icon-input").val("__empty__").trigger("change");
  };

  window.selectIcon = function (iconName) {
    if (dwcoActiveIconField && dwcoActiveIconField.length) {
      dwcoActiveIconField.find(".dwco-icon-preview").html(getIconHtml(iconName));
      dwcoActiveIconField.find(".dwco-icon-input").val(iconName).trigger("change");
      dwcoActiveIconField = null;
    }
    $(".dwco-icon-item").removeClass("dwco-icon-selected");
    $('.dwco-icon-item[data-icon="' + iconName + '"]').addClass("dwco-icon-selected");
    dwcoCloseModal("dwco-icon-modal");
  };

  $("#dwco-icon-search-input").on("keyup", function () {
    var searchText = $(this).val().toLowerCase();
    $(".dwco-icon-item").each(function () {
      $(this).toggle($(this).data("icon").toLowerCase().indexOf(searchText) !== -1);
    });
  });

  // ==================== COLOR PICKER (Pickr) ====================

  var dwcoPickrInstances = {};

  function destroyPickrInstance($input) {
    if (!$input || !$input.length) return;
    $input.each(function () {
      var inputId = $(this).attr("id");
      if (inputId && dwcoPickrInstances[inputId]) {
        try {
          dwcoPickrInstances[inputId].destroyAndRemove();
        } catch (e) {
          // ignore
        }
        delete dwcoPickrInstances[inputId];
      }
      $(this).css("display", "");
      $(this).next(".dwco-pickr-wrapper").remove();
    });
  }

  function initColorPickers($container) {
    ($container || $(document)).find(".dwco-color-picker").each(function () {
      var $input = $(this);
      var inputId = $input.attr("id");

      if (!inputId) {
        inputId = "pickr-" + Math.random().toString(36).substr(2, 9);
        $input.attr("id", inputId);
      }

      if (dwcoPickrInstances[inputId]) return;

      var defaultColor = $input.data("default-color") || "#0071e3";
      var currentColor = $input.val() || defaultColor;

      $input.css("display", "none");

      var $wrapper = $('<div class="dwco-pickr-wrapper"></div>');
      $input.after($wrapper);

      var pickr = Pickr.create({
        el: $wrapper[0],
        theme: "classic",
        default: currentColor,
        swatches: [
          "#0071e3", "#34c759", "#ff3b30", "#ff9500", "#ffc107",
          "#1d1d1f", "#6e6e73", "#e5e5ea", "#f0f0f5", "#ffffff",
          "#059669", "#7c3aed", "#ec4899", "#0891b2", "#ea580c",
          "#000000", "#3b82f6", "#8b5cf6", "#ef4444", "#10b981",
        ],
        components: {
          preview: true,
          opacity: true,
          hue: true,
          interaction: {
            hex: true,
            rgba: true,
            hsla: false,
            hsva: false,
            cmyk: false,
            input: true,
            save: true,
          },
        },
      });

      pickr.on("save", function (color) {
        if (!color) return;
        var colorValue;
        var rgba = color.toRGBA().toString();
        var parts = rgba.match(/[\d.]+/g);
        if (parts && parts.length === 4 && parseFloat(parts[3]) < 1) {
          colorValue =
            "rgba(" +
            parseInt(parts[0]) +
            "," +
            parseInt(parts[1]) +
            "," +
            parseInt(parts[2]) +
            "," +
            parseFloat(parts[3]) +
            ")";
        } else {
          colorValue = color.toHEXA().toString();
          if (colorValue.length === 9) colorValue = colorValue.substring(0, 7);
        }
        $input.val(colorValue);
        pickr.hide();
        $input.trigger("change").trigger("dwco-condition-change");
      });

      pickr.setColor(currentColor);
      dwcoPickrInstances[inputId] = pickr;
    });
  }

  // ==================== DATE PICKERS ====================

  function convertDateFormat(format) {
    var map = {
      Y: "yy", y: "y", m: "mm", n: "m", d: "dd", j: "d", F: "MM", M: "M",
    };
    var result = "", i = 0;
    while (i < format.length) {
      result += map[format.charAt(i)] || format.charAt(i);
      i++;
    }
    return result;
  }

  function parseDateString(dateString) {
    if (!dateString || dateString === "") return null;
    var isoMatch = dateString.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
    if (isoMatch) {
      return new Date(parseInt(isoMatch[1], 10), parseInt(isoMatch[2], 10) - 1, parseInt(isoMatch[3], 10));
    }
    var slashMatch = dateString.match(/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/);
    if (slashMatch) {
      return new Date(parseInt(slashMatch[1], 10), parseInt(slashMatch[2], 10) - 1, parseInt(slashMatch[3], 10));
    }
    var parsed = new Date(dateString);
    return !isNaN(parsed.getTime()) ? parsed : null;
  }

  function initGregorianDatepicker($input, dateFormat, minDate, maxDate) {
    if ($input.data("dwco-datepicker-ready")) return;
    var jqFormat = convertDateFormat(dateFormat);
    var parsedMinDate = parseDateString(minDate);
    var parsedMaxDate = parseDateString(maxDate);
    var currentYear = new Date().getFullYear();
    var options = {
      dateFormat: jqFormat,
      changeMonth: true,
      changeYear: true,
      showButtonPanel: true,
      yearRange:
        (parsedMinDate ? parsedMinDate.getFullYear() : currentYear - 100) +
        ":" +
        (parsedMaxDate ? parsedMaxDate.getFullYear() : currentYear + 10),
      onSelect: function () {
        $(this).trigger("change").trigger("dwco-condition-change");
      },
      beforeShow: function (input, inst) {
        setTimeout(function () {
          inst.dpDiv.css({ "z-index": 9999 });
        }, 0);
      },
    };
    if (parsedMinDate) options.minDate = parsedMinDate;
    if (parsedMaxDate) options.maxDate = parsedMaxDate;
    $input.datepicker(options).data("dwco-datepicker-ready", true).prop("readonly", false);
  }

  function initPersianDatepicker($input, dateFormat, minDate, maxDate) {
    $input.attr({
      "data-jdp": "",
      placeholder: dateFormat,
      readonly: "readonly",
      "data-jdp-only-date": "",
    });
    if (minDate) $input.attr("data-jdp-min-date", minDate);
    else $input.removeAttr("data-jdp-min-date");
    if (maxDate) $input.attr("data-jdp-max-date", maxDate);
    else $input.removeAttr("data-jdp-max-date");
  }

  function startJalaliDatepicker() {
    if (typeof jalaliDatepicker !== "undefined") {
      jalaliDatepicker.startWatch({
        autoShow: true,
        autoHide: true,
        hideAfterChange: true,
        useDropDownYears: true,
        persianDigits: false,
        autoReadOnlyInput: false,
        separatorChars: { date: "/", between: " ", time: ":" },
        minDate: "attr",
        maxDate: "attr",
        days: ["ش", "ی", "د", "س", "چ", "پ", "ج"],
        months: ["فروردین", "اردیبهشت", "خرداد", "تیر", "مرداد", "شهریور", "مهر", "آبان", "آذر", "دی", "بهمن", "اسفند"],
        showTodayBtn: true,
        showEmptyBtn: true,
        zIndex: 9999,
      });
    }
  }

  function initDatePickers($container) {
    ($container || $(document)).find(".dwco-datepicker").each(function () {
      var $input = $(this);
      if ($input.data("dwco-datepicker-initialized")) return;
      $input.data("dwco-datepicker-initialized", true);
      var calendar = $input.data("calendar") || "gregorian";
      var dateFormat = $input.data("date-format") || "Y/m/d";
      var minDate = $input.data("min-date") || null;
      var maxDate = $input.data("max-date") || null;
      if (calendar === "jalali") {
        initPersianDatepicker($input, dateFormat, minDate, maxDate);
      } else {
        initGregorianDatepicker($input, dateFormat, minDate, maxDate);
      }
    });
  }

  startJalaliDatepicker();
  initDatePickers();

  // ==================== IMAGE UPLOAD ====================

  $(document).on("click", ".dwco-image-upload-btn", function (e) {
    e.preventDefault();
    var $field = $(this).closest(".dwco-image-field");
    var $input = $field.find(".dwco-image-input");
    var $preview = $field.find(".dwco-image-preview");
    var $removeBtn = $field.find(".dwco-image-remove-btn");

    var existingFrame = $field.data("dwco-media-frame");
    if (existingFrame) {
      existingFrame.open();
      return;
    }

    var mediaFrame = wp.media({
      title: dwcoSettings.messages.selectImage || "Select Image",
      button: { text: dwcoSettings.messages.useImage || "Use this image" },
      library: { type: "image" },
      multiple: false,
    });

    mediaFrame.on("select", function () {
      var attachment = mediaFrame.state().get("selection").first().toJSON();
      $input.val(attachment.id);
      var thumbUrl =
        attachment.sizes && attachment.sizes.thumbnail
          ? attachment.sizes.thumbnail.url
          : attachment.url;
      $preview.html('<img src="' + thumbUrl + '" alt="">');
      $removeBtn.removeClass("dwco-hidden");
      $input.trigger("dwco-condition-change");
    });

    $field.data("dwco-media-frame", mediaFrame);
    mediaFrame.open();
  });

  $(document).on("click", ".dwco-image-remove-btn", function (e) {
    e.preventDefault();
    var $field = $(this).closest(".dwco-image-field");
    var $input = $field.find(".dwco-image-input");
    var $preview = $field.find(".dwco-image-preview");
    $input.val("");
    $preview.html(
      '<div class="dwco-image-placeholder"><span>' +
        (dwcoSettings.messages.noImage || "No image selected") +
        "</span></div>",
    );
    $(this).addClass("dwco-hidden");
    $input.trigger("dwco-condition-change");
  });

  // ==================== EXPORT / IMPORT / RESET ====================

  $("#dwco-export-btn").on("click", function () {
    var $button = $(this);
    setButtonLoading($button);
    $.ajax({
      url: dwcoSettings.ajax_url,
      method: "POST",
      data: {
        action: dwcoSettings.exportAction,
        nonce: dwcoSettings.saveNonce,
      },
      success: function (response) {
        if (response.success) {
          var blob = new Blob([JSON.stringify(response.data.settings, null, 2)], {
            type: "application/json",
          });
          var link = document.createElement("a");
          link.href = URL.createObjectURL(blob);
          link.download = response.data.filename;
          link.click();
          URL.revokeObjectURL(link.href);
          showToast(
            dwcoSettings.messages.exportSuccess || "Settings exported successfully.",
            "success",
          );
        } else {
          showToast(response.data.message || dwcoSettings.messages.error, "error");
        }
      },
      error: function () {
        showToast(dwcoSettings.messages.error, "error");
      },
      complete: function () {
        resetButton($button);
      },
    });
  });

  $("#dwco-import-btn").on("click", function () {
    $("#dwco-import-file").click();
  });

  $("#dwco-import-file").on("change", function () {
    var file = this.files[0];
    if (!file) return;
    if (confirm(dwcoSettings.messages.importConfirm || "Are you sure you want to import settings?")) {
      var formData = new FormData();
      formData.append("action", dwcoSettings.importAction);
      formData.append("nonce", dwcoSettings.saveNonce);
      formData.append("import_file", file);
      var $button = $("#dwco-import-btn");
      setButtonLoading($button);
      $.ajax({
        url: dwcoSettings.ajax_url,
        method: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          if (response.success) {
            showToast(response.data.message || "Settings imported.", "success");
            setTimeout(function () {
              location.reload();
            }, 1000);
          } else {
            showToast(response.data.message || dwcoSettings.messages.error, "error");
          }
        },
        error: function () {
          showToast(dwcoSettings.messages.error, "error");
        },
        complete: function () {
          resetButton($button);
          $("#dwco-import-file").val("");
        },
      });
    } else {
      $(this).val("");
    }
  });

  $("#dwco-reset-btn").on("click", function () {
    if (confirm(dwcoSettings.messages.resetConfirm || "Are you sure?")) {
      var $button = $(this);
      setButtonLoading($button);
      $.ajax({
        url: dwcoSettings.ajax_url,
        method: "POST",
        data: {
          action: dwcoSettings.resetAction,
          nonce: dwcoSettings.saveNonce,
        },
        success: function (response) {
          if (response.success) {
            showToast(response.data.message || "Settings reset.", "success");
            setTimeout(function () {
              location.reload();
            }, 1000);
          } else {
            showToast(response.data.message || dwcoSettings.messages.error, "error");
          }
        },
        error: function () {
          showToast(dwcoSettings.messages.error, "error");
        },
        complete: function () {
          resetButton($button);
        },
      });
    }
  });

  // ==================== REPEATER ICONS (fallbacks) ====================

  var repeaterFallbackIcons = {
    menu: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
    x: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    calendar: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    check: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    plus: '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
    copy: '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>',
    eye: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
    eyeOff: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>',
    clock: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    star: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
  };

  function repIcon(name) {
    return getIconHtml(name, repeaterFallbackIcons[name] || "");
  }

  // ==================== REPEATER CONFIG CACHE ====================

  var repeaterFieldConfigs = {};

  function cacheRepeaterConfig($repeater) {
    var $fieldsDiv = $repeater.find("> .dwco-repeater-fields");
    var fieldsJson = $fieldsDiv.attr("data-fields");
    var repeaterId = $repeater.data("repeater-id");
    if (!fieldsJson || !repeaterId) return;
    try {
      repeaterFieldConfigs[repeaterId] = JSON.parse(fieldsJson);
    } catch (e) {
      // Invalid config — ignore so rendering can continue.
    }
  }

  $(".dwco-repeater").each(function () {
    cacheRepeaterConfig($(this));
  });

  function getRepeaterFields($repeater) {
    var repeaterId = $repeater.data("repeater-id");
    if (repeaterFieldConfigs[repeaterId]) {
      return repeaterFieldConfigs[repeaterId];
    }

    var parentId = $repeater.data("parent-id");
    if (parentId) {
      if (repeaterFieldConfigs[parentId]) {
        var parentFields = repeaterFieldConfigs[parentId];
        for (var i = 0; i < parentFields.length; i++) {
          if (parentFields[i].type === "repeater" && parentFields[i].id === repeaterId) {
            return parentFields[i].fields || [];
          }
        }
      }
      var $parentRepeater = $repeater.closest('.dwco-repeater[data-repeater-id="' + parentId + '"]');
      if ($parentRepeater.length) {
        var parentParentId = $parentRepeater.data("parent-id");
        if (parentParentId && repeaterFieldConfigs[parentParentId]) {
          var grandparentFields = repeaterFieldConfigs[parentParentId];
          for (var j = 0; j < grandparentFields.length; j++) {
            if (grandparentFields[j].type === "repeater" && grandparentFields[j].id === parentId) {
              var nestedFields = grandparentFields[j].fields || [];
              for (var k = 0; k < nestedFields.length; k++) {
                if (nestedFields[k].type === "repeater" && nestedFields[k].id === repeaterId) {
                  return nestedFields[k].fields || [];
                }
              }
            }
          }
        }
      }
    }

    for (var key in repeaterFieldConfigs) {
      if (key === repeaterId) continue;
      var result = findNestedRepeaterFields(repeaterFieldConfigs[key], repeaterId);
      if (result) return result;
    }
    return [];
  }

  function findNestedRepeaterFields(fields, targetId) {
    if (!fields) return null;
    for (var i = 0; i < fields.length; i++) {
      if (fields[i].type === "repeater") {
        if (fields[i].id === targetId) return fields[i].fields || [];
        var nested = findNestedRepeaterFields(fields[i].fields, targetId);
        if (nested) return nested;
      }
    }
    return null;
  }

  // ==================== SORTABLE LISTS ====================

  function initRepeaterSortables() {
    $(".dwco-sortable-list").each(function () {
      var $list = $(this);
      if ($list.hasClass("ui-sortable")) return;
      $list.sortable({
        handle: ".dwco-sortable-handle",
        placeholder: "dwco-sortable-placeholder",
        tolerance: "pointer",
        update: function () {
          reindexRepeaterItems($(this));
          triggerRepeaterChange();
        },
      });
    });
  }

  function reindexRepeaterItems($list) {
    $list.find("> .dwco-sortable-item").each(function () {
      var $item = $(this);
      var itemIndex = $(this).index() + 1;
      $item.find("> .dwco-sortable-card > .dwco-sortable-header .dwco-item-number").text(itemIndex);
      $item.attr("data-index", itemIndex);
      $item.find("[name]").each(function () {
        var oldName = $(this).attr("name");
        if (!oldName) return;
        var $repeater = $item.closest(".dwco-repeater");
        var repeaterId = $repeater.data("repeater-id");
        if (!repeaterId) return;
        var escaped = repeaterId.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        var regex = new RegExp("(" + escaped + "\\]\\[)(\\d+)");
        var newName = oldName.replace(regex, "$1" + itemIndex);
        $(this).attr("name", newName);
      });
      $item
        .find("> .dwco-sortable-card > .dwco-sortable-body > .dwco-field > .dwco-control > .dwco-repeater > .dwco-sortable-list")
        .each(function () {
          reindexRepeaterItems($(this));
        });
    });
  }

  // ==================== REPEATER ITEM BUILDERS ====================

  function buildRepeaterItemHtml(repeaterId, index, fields, parentId, parentIndex) {
    var html =
      '<li class="dwco-sortable-item"><div class="dwco-sortable-card dwco-sortable-collapsed"><div class="dwco-sortable-header" style="cursor:pointer;">';
    html +=
      '<span class="dwco-sortable-handle">' + repIcon("menu") +
      '</span><span class="dwco-sortable-arrow">▼</span>';
    html +=
      '<h4 class="dwco-sortable-title"><span class="dwco-item-title">' +
      (dwcoSettings.messages.newItem || "New item") +
      ' <span class="dwco-item-number">' + index + "</span></span></h4>";
    html +=
      '<button type="button" class="dwco-sortable-delete">' + repIcon("x") +
      '</button></div><div class="dwco-sortable-body">';
    html += buildFieldsHtml(fields, repeaterId, index, parentId, parentIndex);
    html += "</div></div></li>";
    return html;
  }

  /**
   * Build the inner HTML for one repeater item.
   *
   * When $parentId/$parentIndex are provided, the name attribute is nested one
   * level deeper (parent > index > childId > childIndex) so the same builder
   * works for top-level and nested repeaters.
   */
  function buildFieldsHtml(fields, repeaterId, index, parentId, parentIndex) {
    var namePrefix;
    if (parentId && parentIndex !== undefined && parentIndex !== null) {
      namePrefix =
        dwcoSettings.optionName +
        "[" + parentId + "][" + parentIndex + "][" + repeaterId + "][" + index + "]";
    } else {
      namePrefix = dwcoSettings.optionName + "[" + repeaterId + "][" + index + "]";
    }

    var html = "";
    for (var i = 0; i < fields.length; i++) {
      var f = fields[i];
      var name = namePrefix + "[" + f.id + "]";
      var uniquePrefix = (f.id || "") + "-" + index + "-";
      var cond = "";

      if (f.condition) {
        if (f.condition.field) {
          var cv = f.condition.value;
          if (Array.isArray(cv)) cv = JSON.stringify(cv);
          cond =
            ' data-condition-field="' + escAttr(f.condition.field) +
            '" data-condition-operator="' + escAttr(f.condition.operator || "==") +
            '" data-condition-value="' + escAttr(cv) + '"';
        } else if (f.condition.rules && Array.isArray(f.condition.rules)) {
          cond =
            ' data-condition-logic="' + escAttr(f.condition.logic || "AND") +
            '" data-condition-rules="' + escAttr(JSON.stringify(f.condition.rules)) + '"';
        }
      }

      var hiddenClass = f.condition ? " dwco-conditional-hidden" : "";

      html += '<div class="dwco-field' + hiddenClass + '"' + cond + ">";
      if (f.label && f.type !== "switch" && f.type !== "color") {
        html += '<label class="dwco-label">' + escHtml(f.label) + "</label>";
      }
      if (f.description) {
        html += '<p class="dwco-description">' + escHtml(f.description) + "</p>";
      }
      html += '<div class="dwco-control">';

      switch (f.type) {
        case "text": {
          var liveTitleAttr = f.live_title
            ? ' data-live-title="true" class="dwco-input dwco-live-title-input"'
            : ' class="dwco-input"';
          html +=
            "<input" + liveTitleAttr +
            ' type="text" name="' + escAttr(name) +
            '" value="' + escAttr(f.default || "") +
            '" placeholder="' + escAttr(f.placeholder || "") + '">';
          break;
        }
        case "url":
          html +=
            '<input class="dwco-input dwco-input-url" type="url" name="' + escAttr(name) +
            '" value="' + escAttr(f.default || "") +
            '" placeholder="' + escAttr(f.placeholder || "") +
            '" dir="ltr" autocomplete="off">';
          break;
        case "number":
          html +=
            '<input class="dwco-input" type="number" name="' + escAttr(name) +
            '" value="' + escAttr(f.default || "") +
            '" placeholder="' + escAttr(f.placeholder || "") + '"' +
            (f.min !== undefined ? ' min="' + escAttr(f.min) + '"' : "") +
            (f.max !== undefined ? ' max="' + escAttr(f.max) + '"' : "") +
            (f.step !== undefined ? ' step="' + escAttr(f.step) + '"' : ' step="1"') + ">";
          break;
        case "date":
          html +=
            '<div class="dwco-date-field"><input class="dwco-input dwco-datepicker" type="text" name="' +
            escAttr(name) + '" value="' + escAttr(f.default || "") +
            '" placeholder="' + escAttr(f.placeholder || "") +
            '" data-date-format="' + escAttr(f.date_format || "Y/m/d") +
            '" data-calendar="' + escAttr(f.calendar || "gregorian") +
            '" data-min-date="' + escAttr(f.min_date || "") +
            '" data-max-date="' + escAttr(f.max_date || "") +
            '" autocomplete="off"><span class="dwco-date-icon">' +
            repIcon("calendar") + "</span></div>";
          break;
        case "time":
          html +=
            '<div class="dwco-time-field"><input class="dwco-input dwco-timepicker" type="time" name="' +
            escAttr(name) + '" value="' + escAttr(f.default || "") +
            '" placeholder="' + escAttr(f.placeholder || "") +
            '"><span class="dwco-time-icon">' + repIcon("clock") + "</span></div>";
          break;
        case "textarea":
          html +=
            '<textarea class="dwco-textarea" name="' + escAttr(name) +
            '" rows="' + escAttr(f.rows || 3) +
            '" placeholder="' + escAttr(f.placeholder || "") + '">' +
            escHtml(f.default || "") + "</textarea>";
          break;
        case "switch": {
          var checked = String(f.default || "") === "1" ? " checked" : "";
          html +=
            '<div class="dwco-switch-container"><div class="dwco-switch-info"><span class="dwco-switch-label">' +
            escHtml(f.label || "") +
            '</span></div><label class="dwco-switch"><input type="checkbox" name="' +
            escAttr(name) + '" value="1"' + checked +
            '><span class="dwco-switch-slider"></span></label></div>';
          break;
        }
        case "select": {
          var opts = f.options || {};
          html += '<select class="dwco-select" name="' + escAttr(name) + '">';
          if (Object.prototype.hasOwnProperty.call(opts, "")) {
            var isSelected = !f.default || f.default === "" ? " selected" : "";
            html +=
              '<option value=""' + isSelected + ">" + escHtml(opts[""]) + "</option>";
            delete opts[""];
          }
          for (var k in opts) {
            if (Object.prototype.hasOwnProperty.call(opts, k)) {
              html +=
                '<option value="' + escAttr(k) + '"' +
                (String(f.default) === String(k) ? " selected" : "") + ">" +
                escHtml(opts[k]) + "</option>";
            }
          }
          html += "</select>";
          break;
        }
        case "radio":
          if (f.options) {
            for (var rk in f.options) {
              if (Object.prototype.hasOwnProperty.call(f.options, rk)) {
                html +=
                  '<label class="dwco-radio-label"><input class="dwco-radio" type="radio" id="' +
                  escAttr(uniquePrefix + rk) + '" name="' + escAttr(name) +
                  '" value="' + escAttr(rk) + '"' +
                  (String(f.default) === String(rk) ? " checked" : "") +
                  "><span>" + escHtml(f.options[rk]) + "</span></label>";
              }
            }
          }
          break;
        case "checkbox": {
          var defaults = f.default || [];
          if (!Array.isArray(defaults)) defaults = [defaults];
          var defaultStrings = defaults.map(String);
          if (f.options) {
            for (var ck in f.options) {
              if (Object.prototype.hasOwnProperty.call(f.options, ck)) {
                html +=
                  '<label class="dwco-checkbox-label"><input class="dwco-checkbox" type="checkbox" id="' +
                  escAttr(uniquePrefix + ck) + '" name="' + escAttr(name) + '[]"' +
                  ' value="' + escAttr(ck) + '"' +
                  (defaultStrings.indexOf(String(ck)) !== -1 ? " checked" : "") +
                  "><span>" + escHtml(f.options[ck]) + "</span></label>";
              }
            }
          }
          break;
        }
        case "color": {
          var cd = f.default || "#0071e3";
          html +=
            '<div class="dwco-color-container"><div class="dwco-color-info"><span class="dwco-switch-label">' +
            escHtml(f.label || "") +
            '</span></div><div class="dwco-color-picker-wrapper"><input class="dwco-color-picker" type="text" name="' +
            escAttr(name) + '" value="' + escAttr(f.default || cd) +
            '" data-default-color="' + escAttr(cd) + '"></div></div>';
          break;
        }
        case "image":
          html +=
            '<div class="dwco-image-field"><div class="dwco-image-preview"><div class="dwco-image-placeholder"><span>' +
            escHtml(dwcoSettings.messages.noImage || "No image selected") +
            '</span></div></div><div class="dwco-image-actions"><button type="button" class="dwco-btn dwco-btn-primary dwco-image-upload-btn">' +
            escHtml(dwcoSettings.messages.selectImage || "Upload Image") +
            '</button><button type="button" class="dwco-btn dwco-image-remove-btn dwco-hidden">' +
            escHtml(dwcoSettings.messages.removeImage || "Remove") +
            '</button></div><input type="hidden" class="dwco-image-input" name="' +
            escAttr(name) + '" value=""></div>';
          break;
        case "icon": {
          var iconDef = f.default || "circle";
          var iconClass = "dwco-icon-field-" + (f.id || "") + "-" + index;
          html +=
            '<div class="dwco-icon-field ' + escAttr(iconClass) +
            '"><div class="dwco-icon-preview">' + repIcon(iconDef) + "</div>";
          html +=
            '<button type="button" class="dwco-btn dwco-btn-primary dwco-icon-btn-choose" onclick="dwcoOpenModal(\'dwco-icon-modal\', \'.' +
            escAttr(iconClass) + "')\">" +
            escHtml(dwcoSettings.messages.chooseIcon || "Choose Icon") + "</button>";
          html +=
            '<input type="hidden" class="dwco-icon-input" name="' + escAttr(name) +
            '" value="' + escAttr(iconDef) + '"></div>';
          break;
        }
        case "multiselect": {
          var mDefaults = f.default || [];
          if (!Array.isArray(mDefaults)) mDefaults = [mDefaults];
          var mDefaultStrings = mDefaults.map(String);
          html +=
            '<div class="dwco-multiselect" data-multiselect-id="' +
            escAttr((f.id || "") + "_" + index) +
            '"><div class="dwco-multiselect-tags">';
          if (f.options) {
            for (var mi = 0; mi < mDefaults.length; mi++) {
              if (f.options[mDefaults[mi]]) {
                html +=
                  '<span class="dwco-multiselect-tag" data-value="' + escAttr(mDefaults[mi]) + '">' +
                  escHtml(f.options[mDefaults[mi]]) +
                  '<button type="button" class="dwco-multiselect-tag-remove">×</button></span>';
              }
            }
          }
          html +=
            '</div><div class="dwco-multiselect-dropdown"><div class="dwco-multiselect-search"><input type="text" class="dwco-multiselect-search-input" placeholder="' +
            escAttr(f.placeholder || "Select options...") +
            '" autocomplete="off"><span class="dwco-multiselect-arrow">▼</span></div><div class="dwco-multiselect-options">';
          if (f.options) {
            for (var mk in f.options) {
              if (Object.prototype.hasOwnProperty.call(f.options, mk)) {
                var selected = mDefaultStrings.indexOf(String(mk)) !== -1;
                html +=
                  '<div class="dwco-multiselect-option' +
                  (selected ? " dwco-multiselect-option-selected" : "") +
                  '" data-value="' + escAttr(mk) +
                  '"><span class="dwco-multiselect-checkbox">' +
                  (selected ? repIcon("check") : "") +
                  '</span><span class="dwco-multiselect-option-label">' +
                  escHtml(f.options[mk]) + "</span></div>";
              }
            }
          }
          html += "</div></div>";
          for (var hi = 0; hi < mDefaults.length; hi++) {
            if (f.options && f.options[mDefaults[hi]]) {
              html +=
                '<input type="hidden" name="' + escAttr(name) + '[]" value="' +
                escAttr(mDefaults[hi]) + '" class="dwco-multiselect-input">';
            }
          }
          html += "</div>";
          break;
        }
        case "gallery":
          html +=
            '<div class="dwco-gallery" data-gallery-id="' +
            escAttr((f.id || "") + "_" + index) +
            '" data-max="' + escAttr(f.max || 999) +
            '"><div class="dwco-gallery-grid"><div class="dwco-gallery-item dwco-gallery-add"><div class="dwco-gallery-add-inner"><span class="dwco-gallery-add-icon">' +
            repIcon("plus") +
            '</span><span class="dwco-gallery-add-text">' +
            escHtml(f.add_text || "Add Images") +
            "</span></div></div></div></div>";
          break;
        case "range": {
          var rMin = f.min || 0;
          var rMax = f.max || 100;
          var rDefault = f.default || rMin;
          var rPercent = rMax - rMin > 0 ? ((rDefault - rMin) / (rMax - rMin)) * 100 : 0;
          rPercent = Math.max(0, Math.min(100, rPercent));
          html +=
            '<div class="dwco-range-field"><div class="dwco-range-slider-wrapper"><input class="dwco-range-slider" type="range" name="' +
            escAttr(name) + '" value="' + escAttr(rDefault) +
            '" min="' + escAttr(rMin) + '" max="' + escAttr(rMax) +
            '" step="' + escAttr(f.step || 1) +
            '" data-unit="' + escAttr(f.unit || "") +
            '" style="--dwco-range-percent: ' + rPercent +
            '%;"><div class="dwco-range-track"><div class="dwco-range-fill" style="width: ' +
            rPercent +
            '%;"></div><div class="dwco-range-thumb" style="left: ' +
            rPercent +
            '%;"></div></div></div><div class="dwco-range-value"><span class="dwco-range-number">' +
            escHtml(rDefault) + "</span>" +
            (f.unit ? '<span class="dwco-range-unit">' + escHtml(f.unit) + "</span>" : "") +
            "</div></div>";
          break;
        }
        case "password":
          html +=
            '<div class="dwco-password-field"><input class="dwco-input" type="password" name="' +
            escAttr(name) + '" value="' + escAttr(f.default || "") +
            '" placeholder="' + escAttr(f.placeholder || "") +
            '" autocomplete="off"><button type="button" class="dwco-password-toggle" tabindex="-1"><span class="dwco-password-show">' +
            repIcon("eye") + '</span><span class="dwco-password-hide">' +
            repIcon("eyeOff") + "</span></button></div>";
          break;
        case "code":
          html +=
            '<div class="dwco-code-editor" data-language="' +
            escAttr(f.language || "css") +
            '"><div class="dwco-code-header"><span class="dwco-code-language">' +
            escHtml((f.language || "css").toUpperCase()) +
            '</span><button type="button" class="dwco-code-copy" title="' +
            escAttr(dwcoSettings.messages.copyCode || "Copy code") + '">' +
            repIcon("copy") +
            '</button></div><div class="dwco-code-body"><div class="dwco-code-lines"><span>1</span></div><div class="dwco-code-textarea-wrapper"><textarea class="dwco-code-textarea" name="' +
            escAttr(name) + '" rows="' + escAttr(f.rows || 6) +
            '" spellcheck="false">' + escHtml(f.default || "") +
            "</textarea></div></div></div>";
          break;
        case "editor":
          html +=
            '<div class="dwco-control"><textarea class="dwco-editor-area" name="' +
            escAttr(name) + '" rows="' + escAttr(f.rows || 8) + '">' +
            escHtml(f.default || "") + "</textarea></div>";
          break;
        case "repeater": {
          var nestedId = f.id;
          var nestedFields = f.fields || [];
          var nestedAddText = f.add_text || "Add Item";
          var nestedMin = f.min || 0;
          var nestedMax = f.max || 999;
          html +=
            '<div class="dwco-repeater" data-repeater-id="' + escAttr(nestedId) +
            '" data-min="' + escAttr(nestedMin) +
            '" data-max="' + escAttr(nestedMax) +
            '" data-parent-id="' + escAttr(repeaterId) +
            '" data-parent-index="' + escAttr(index) +
            '"><ul class="dwco-sortable-list"></ul><button type="button" class="dwco-btn dwco-repeater-add-btn"><span class="dwco-btn-icon">' +
            repIcon("plus") + "</span>" + escHtml(nestedAddText) +
            '</button><div class="dwco-repeater-fields" style="display:none;" data-fields="' +
            escAttr(JSON.stringify(nestedFields)) + '"></div></div>';
          break;
        }
        default:
          // Unknown field type — render an empty control so the layout stays consistent.
          break;
      }

      html += "</div></div>";
    }
    return html;
  }

  // ==================== REPEATER EVENTS ====================

  $(document).on("click", ".dwco-repeater-add-btn", function (e) {
    e.preventDefault();
    var $btn = $(this);
    var $repeater = $btn.closest(".dwco-repeater");
    var repeaterId = $repeater.data("repeater-id");
    var maxItems = $repeater.data("max") || 999;
    var $list = $repeater.find("> .dwco-sortable-list");
    var currentCount = $list.children(".dwco-sortable-item").length;
    var parentId = $repeater.data("parent-id");
    var parentIndex = $repeater.data("parent-index");

    if (currentCount >= maxItems) {
      showToast(dwcoSettings.messages.maxItemsReached || "Maximum items reached.", "error");
      return;
    }

    var newIndex = currentCount + 1;
    var fields = getRepeaterFields($repeater);
    var $newItem = $(buildRepeaterItemHtml(repeaterId, newIndex, fields, parentId, parentIndex));

    $newItem.find("> .dwco-sortable-card").addClass("dwco-sortable-collapsed");
    $list.append($newItem);

    // Cache config for the newly rendered nested repeater.
    $newItem.find(".dwco-repeater").each(function () {
      cacheRepeaterConfig($(this));
    });

    initAllComponents($newItem);
    setTimeout(function () {
      initConditionalLogic();
    }, 300);
    triggerRepeaterChange();
    $("html, body").animate({ scrollTop: $newItem.offset().top - 100 }, 300);
  });

  $(document).on("click", ".dwco-sortable-delete", function (e) {
    e.preventDefault();
    var $item = $(this).closest(".dwco-sortable-item");
    var $repeater = $item.closest(".dwco-repeater");
    var minItems = $repeater.data("min") || 0;
    var $list = $repeater.find("> .dwco-sortable-list");
    var currentCount = $list.children(".dwco-sortable-item").length;

    if (currentCount <= minItems) {
      showToast(dwcoSettings.messages.minItemsRequired || "Minimum items required.", "error");
      return;
    }

    if (!confirm(dwcoSettings.messages.confirmDelete || "Are you sure?")) return;

    $item.find(".dwco-color-picker").each(function () {
      destroyPickrInstance($(this));
    });

    $item.css({ opacity: 0, transform: "scale(0.9)" }).slideUp(300, function () {
      $(this).remove();
      reindexRepeaterItems($list);
      triggerRepeaterChange();
    });
  });

  $(document).on("click", ".dwco-sortable-header", function (e) {
    if ($(e.target).closest(".dwco-sortable-delete, .dwco-sortable-handle").length) return;
    var $item = $(this).closest(".dwco-sortable-item");
    var $body = $item.find("> .dwco-sortable-card > .dwco-sortable-body");
    var $card = $item.find("> .dwco-sortable-card");
    $body.slideToggle(200, function () {
      if ($body.is(":visible")) initColorPickers($body);
    });
    $card.toggleClass("dwco-sortable-collapsed");
    e.stopPropagation();
  });

  // ==================== LIVE TITLE ====================

  function initLiveTitles() {
    $(document)
      .off("keyup.dwco-live-title change.dwco-live-title", ".dwco-live-title-input")
      .on("keyup.dwco-live-title change.dwco-live-title", ".dwco-live-title-input", function () {
        var $input = $(this);
        var newTitle = $input.val().trim() || $input.attr("placeholder") || "New item";
        var $item = $input.closest(".dwco-sortable-item");
        var $titleSpan = $item.find("> .dwco-sortable-card > .dwco-sortable-header .dwco-item-title");
        var $numberSpan = $titleSpan.find("> .dwco-item-number");
        if ($numberSpan.length) {
          $titleSpan.contents().each(function () {
            if (this.nodeType === 3) this.remove();
          });
          $numberSpan.before(document.createTextNode(newTitle + " "));
        } else {
          $titleSpan.text(newTitle);
        }
      });
  }

  // ==================== MASTER RE-INITIALIZER ====================

  function triggerRepeaterChange() {
    $(document).trigger("dwco-repeater-changed");
  }

  function initAllComponents($container) {
    initColorPickers($container);
    initDatePickers($container);
    if (typeof jalaliDatepicker !== "undefined") {
      jalaliDatepicker.updateOptions({ minDate: "attr", maxDate: "attr" });
    }
    initRepeaterSortables();
    initMultiSelects();
    initGalleryFields();
    initGallerySortable();
    initRangeSliders();
    initCodeEditors();
    initLiveTitles();
  }

  $(document).on("dwco-repeater-changed", function () {
    setTimeout(function () {
      initConditionalLogic();
      initColorPickers();
      initMultiSelects();
      initGalleryFields();
      initGallerySortable();
      initRangeSliders();
      initCodeEditors();
      initRepeaterSortables();
      initLiveTitles();
    }, 100);
  });

  // ==================== CUSTOM BUTTON ====================

  $(document).on("click", ".dwco-custom-button", function () {
    var $button = $(this);
    var action = $button.data("action");
    if (!action) return;
    var $result = $button.siblings(".dwco-button-result");
    setButtonLoading($button);
    $result.text("").removeClass("dwco-button-success dwco-button-error");
    $.ajax({
      url: dwcoSettings.ajax_url,
      method: "POST",
      data: {
        action: action,
        field_id: $button.data("field-id"),
        nonce: dwcoSettings.saveNonce,
      },
      success: function (response) {
        $result
          .text(response.data.message || (response.success ? "✓ Done" : "✕ Error"))
          .addClass(response.success ? "dwco-button-success" : "dwco-button-error")
          .removeClass(response.success ? "dwco-button-error" : "dwco-button-success");
      },
      error: function () {
        $result.text("✕ Connection error").removeClass("dwco-button-success").addClass("dwco-button-error");
      },
      complete: function () {
        resetButton($button);
        setTimeout(function () {
          $result.text("").removeClass("dwco-button-success dwco-button-error");
        }, 5000);
      },
    });
  });

  // ==================== CONDITIONAL LOGIC ====================

  function initConditionalLogic() {
    $("[data-condition-field], [data-condition-rules]").each(function () {
      var $field = $(this);
      var rulesJson = $field.data("condition-rules");
      if (rulesJson) {
        var logic = $field.data("condition-logic") || "AND";
        var rules = typeof rulesJson === "string" ? JSON.parse(rulesJson) : rulesJson;
        checkMultiCondition($field, rules, logic);
        return;
      }
      var sourceFieldId = $field.data("condition-field");
      var operator = $field.data("condition-operator") || "==";
      var expectedValue = $field.data("condition-value");
      var $sourceField = findSourceField(sourceFieldId, $field);
      if ($sourceField.length) {
        checkSingleCondition($field, $sourceField, operator, expectedValue);
      }
    });
  }

  function findSourceField(sourceFieldId, $target) {
    var $repeaterItem = $target.closest(".dwco-sortable-item");
    var $sourceField;
    var escapedId = String(sourceFieldId).replace(/\[/g, "\\[").replace(/\]/g, "\\]");

    if ($repeaterItem.length) {
      $sourceField = $repeaterItem.find('[name$="\\[' + escapedId + '\\]"]').first();
      if (!$sourceField.length) {
        $sourceField = $repeaterItem.find('[name$="\\[' + escapedId + '\\]\\[\\]"]').first();
      }
      if (!$sourceField.length) {
        var $parentRepeater = $target.closest(".dwco-repeater[data-parent-id]");
        if ($parentRepeater.length) {
          var $parentItem = $parentRepeater.closest(".dwco-sortable-item");
          if ($parentItem.length) {
            $sourceField = $parentItem.find('[name$="\\[' + escapedId + '\\]"]').first();
            if (!$sourceField.length) {
              $sourceField = $parentItem.find('[name$="\\[' + escapedId + '\\]\\[\\]"]').first();
            }
          }
        }
      }
    } else {
      $sourceField = $('[name$="\\[' + escapedId + '\\]"]').first();
      if (!$sourceField.length) {
        $sourceField = $('[name$="\\[' + escapedId + '\\]\\[\\]"]').first();
      }
    }
    return $sourceField;
  }

  function checkMultiCondition($field, rules, logic) {
    var results = [];
    rules.forEach(function (rule) {
      var $source = findSourceField(rule.field, $field);
      if ($source.length) {
        results.push(evaluateCondition(getFieldValue($source), rule.operator || "==", rule.value));
      } else {
        results.push(false);
      }
    });
    var isVisible = logic === "OR" ? results.indexOf(true) !== -1 : results.indexOf(false) === -1;
    applyConditionVisibility($field, isVisible);
  }

  function checkSingleCondition($field, $sourceField, operator, expectedValue) {
    var currentValue = getFieldValue($sourceField);
    var isVisible = evaluateCondition(currentValue, operator, expectedValue);
    applyConditionVisibility($field, isVisible);
  }

  function applyConditionVisibility($field, isVisible) {
    var $wrapper = $field.hasClass("dwco-field") ? $field : $field.closest(".dwco-field");
    if (!$wrapper.length) $wrapper = $field;
    var $prevDivider = $wrapper.prev(".dwco-divider");

    $wrapper.toggleClass("dwco-conditional-hidden", !isVisible);
    if ($prevDivider.length) {
      $prevDivider.toggleClass("dwco-conditional-hidden", !isVisible).toggle(isVisible);
    }
    $wrapper.find("input, textarea, select").prop("disabled", !isVisible);
  }

  function getFieldValue($field) {
    if ($field.closest(".dwco-switch").length) {
      var $checkbox = $field.closest(".dwco-switch").find('input[type="checkbox"]');
      if ($checkbox.length) return $checkbox.is(":checked") ? "1" : "0";
    }
    if ($field.is('input[type="checkbox"]') && $field.closest(".dwco-switch").length) {
      return $field.is(":checked") ? "1" : "0";
    }
    var type = $field.attr("type");
    var tagName = $field.prop("tagName").toLowerCase();

    if (type === "checkbox" && $field.attr("name") && $field.attr("name").indexOf("[]") !== -1) {
      var values = [];
      var checkboxName = $field.attr("name").replace(/\[\]$/, "");
      var escapedName = checkboxName.replace(/([!"#$%&'()*+,.\/:;<=>?@[\]^`{|}~])/g, "\\$1");
      $('[name="' + escapedName + '[]"]:checked').each(function () {
        values.push($(this).val());
      });
      return values;
    }
    if (type === "radio") {
      var radioName = $field.attr("name");
      var escapedRadioName = radioName.replace(/([!"#$%&'()*+,.\/:;<=>?@[\]^`{|}~])/g, "\\$1");
      var checkedValue = $('[name="' + escapedRadioName + '"]:checked').val();
      return checkedValue || "";
    }
    if (tagName === "select") return $field.val() || "";
    return $field.val() || "";
  }

  function evaluateCondition(currentValue, operator, expectedValue) {
    if (
      typeof expectedValue === "string" &&
      expectedValue.length > 0 &&
      expectedValue.charAt(0) === "[" &&
      expectedValue.charAt(expectedValue.length - 1) === "]"
    ) {
      try {
        expectedValue = JSON.parse(expectedValue);
      } catch (e) {
        // keep as string
      }
    }
    switch (operator) {
      case "==":
        if (Array.isArray(currentValue)) {
          if (Array.isArray(expectedValue)) return arraysEqual(currentValue, expectedValue);
          return currentValue.indexOf(String(expectedValue)) !== -1;
        }
        return String(currentValue) === String(expectedValue);
      case "!=":
        if (Array.isArray(currentValue)) {
          if (Array.isArray(expectedValue)) return !arraysEqual(currentValue, expectedValue);
          return currentValue.indexOf(String(expectedValue)) === -1;
        }
        return String(currentValue) !== String(expectedValue);
      case ">":
        return parseFloat(currentValue) > parseFloat(expectedValue);
      case "<":
        return parseFloat(currentValue) < parseFloat(expectedValue);
      case ">=":
        return parseFloat(currentValue) >= parseFloat(expectedValue);
      case "<=":
        return parseFloat(currentValue) <= parseFloat(expectedValue);
      case "contains":
        if (Array.isArray(currentValue)) {
          return currentValue.map(String).indexOf(String(expectedValue)) !== -1;
        }
        return String(currentValue).indexOf(String(expectedValue)) !== -1;
      case "in":
        if (Array.isArray(expectedValue)) {
          return expectedValue.map(String).indexOf(String(currentValue)) !== -1;
        }
        return false;
      case "not_in":
        if (Array.isArray(expectedValue)) {
          return expectedValue.map(String).indexOf(String(currentValue)) === -1;
        }
        return true;
      case "empty":
        if (Array.isArray(currentValue)) return currentValue.length === 0;
        return !currentValue || currentValue === "" || currentValue === "0" || currentValue === 0;
      case "not_empty":
        if (Array.isArray(currentValue)) return currentValue.length > 0;
        return currentValue && currentValue !== "" && currentValue !== "0" && currentValue !== 0;
      default:
        return String(currentValue) === String(expectedValue);
    }
  }

  function arraysEqual(arr1, arr2) {
    if (arr1.length !== arr2.length) return false;
    var s1 = arr1.slice().sort();
    var s2 = arr2.slice().sort();
    for (var i = 0; i < s1.length; i++) {
      if (String(s1[i]) !== String(s2[i])) return false;
    }
    return true;
  }

  // ==================== CONDITIONAL EVENT HANDLERS ====================

  $("#dwco-settings-form").on("change input", "select, input, textarea", function () {
    initConditionalLogic();
  });

  $(document).on("change", ".dwco-switch input[type='checkbox']", function () {
    $(this).trigger("dwco-condition-change");
  });

  // ==================== MULTI SELECT ====================

  function initMultiSelects() {
    $(document)
      .off("click.dwco-multiselect-toggle")
      .on("click.dwco-multiselect-toggle", ".dwco-multiselect-search", function (e) {
        e.stopPropagation();
        var $dropdown = $(this).closest(".dwco-multiselect-dropdown");
        var $options = $dropdown.find(".dwco-multiselect-options");
        var isOpen = $options.is(":visible");
        $(".dwco-multiselect-options").not($options).slideUp(200);
        $(".dwco-multiselect-dropdown").not($dropdown).removeClass("dwco-multiselect-open");
        if (!isOpen) {
          $options.slideDown(200);
          $dropdown.addClass("dwco-multiselect-open");
          $dropdown.find(".dwco-multiselect-search-input").focus();
        } else {
          $options.slideUp(200);
          $dropdown.removeClass("dwco-multiselect-open");
        }
      });

    $(document)
      .off("click.dwco-multiselect-option")
      .on("click.dwco-multiselect-option", ".dwco-multiselect-option", function (e) {
        e.stopPropagation();
        var $option = $(this);
        var $ms = $option.closest(".dwco-multiselect");
        var value = $option.data("value");
        var label = $option.find(".dwco-multiselect-option-label").text();
        if ($option.hasClass("dwco-multiselect-option-selected")) {
          $option.removeClass("dwco-multiselect-option-selected").find(".dwco-multiselect-checkbox").empty();
          $ms.find('.dwco-multiselect-tag[data-value="' + value + '"]').remove();
          $ms.find('.dwco-multiselect-input[value="' + value + '"]').remove();
        } else {
          $option
            .addClass("dwco-multiselect-option-selected")
            .find(".dwco-multiselect-checkbox")
            .html(repIcon("check"));
          $ms.find(".dwco-multiselect-tags").append(
            '<span class="dwco-multiselect-tag" data-value="' + value + '">' + label +
            '<button type="button" class="dwco-multiselect-tag-remove">×</button></span>',
          );
          $ms.append(
            '<input type="hidden" name="' +
            $ms.find(".dwco-multiselect-input").first().attr("name") +
            '" value="' + value + '" class="dwco-multiselect-input">',
          );
        }
        $ms.find(".dwco-multiselect-input").first().trigger("dwco-condition-change");
      });

    $(document)
      .off("click.dwco-multiselect-tag")
      .on("click.dwco-multiselect-tag", ".dwco-multiselect-tag-remove", function (e) {
        e.stopPropagation();
        var $tag = $(this).closest(".dwco-multiselect-tag");
        var $ms = $tag.closest(".dwco-multiselect");
        var value = $tag.data("value");
        $tag.remove();
        $ms.find('.dwco-multiselect-option[data-value="' + value + '"]')
          .removeClass("dwco-multiselect-option-selected")
          .find(".dwco-multiselect-checkbox").empty();
        $ms.find('.dwco-multiselect-input[value="' + value + '"]').remove();
        $ms.find(".dwco-multiselect-input").first().trigger("dwco-condition-change");
      });

    $(document)
      .off("keyup.dwco-multiselect-search")
      .on("keyup.dwco-multiselect-search", ".dwco-multiselect-search-input", function () {
        var st = $(this).val().toLowerCase();
        $(this).closest(".dwco-multiselect-dropdown").find(".dwco-multiselect-option").each(function () {
          $(this).toggle($(this).find(".dwco-multiselect-option-label").text().toLowerCase().indexOf(st) !== -1);
        });
      });

    $(document)
      .off("click.dwco-multiselect-outside")
      .on("click.dwco-multiselect-outside", function () {
        $(".dwco-multiselect-options").slideUp(200);
        $(".dwco-multiselect-dropdown").removeClass("dwco-multiselect-open");
      });
  }

  // ==================== GALLERY ====================

  function initGalleryFields() {
    $(document)
      .off("click.dwco-gallery-add")
      .on("click.dwco-gallery-add", ".dwco-gallery-add", function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var $gallery = $btn.closest(".dwco-gallery");
        var max = $gallery.data("max") || 999;
        var current = $gallery.find(".dwco-gallery-item:not(.dwco-gallery-add)").length;
        if (current >= max) {
          showToast(dwcoSettings.messages.maxItemsReached || "Maximum reached.", "error");
          return;
        }
        var frame = wp.media({
          title: dwcoSettings.messages.selectImages || "Select Images",
          button: { text: dwcoSettings.messages.addImages || "Add Images" },
          library: { type: "image" },
          multiple: true,
        });
        frame.on("select", function () {
          var attachments = frame.state().get("selection").toJSON();
          var added = 0;
          attachments.forEach(function (att) {
            if (current + added >= max) return;
            var url = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
            $btn.before(
              '<div class="dwco-gallery-item" data-attachment-id="' + att.id +
              '"><div class="dwco-gallery-item-inner"><img src="' + url +
              '" alt=""><button type="button" class="dwco-gallery-item-remove">' +
              repIcon("x") +
              '</button><div class="dwco-gallery-item-overlay"><span class="dwco-gallery-item-edit">' +
              repIcon("edit") +
              '</span></div></div><input type="hidden" name="' +
              getGalleryInputName($gallery) + '" value="' + att.id + '"></div>',
            );
            added++;
          });
          $gallery.find("input[type='hidden']").first().trigger("dwco-condition-change");
        });
        frame.open();
      });

    $(document)
      .off("click.dwco-gallery-remove")
      .on("click.dwco-gallery-remove", ".dwco-gallery-item-remove", function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $item = $(this).closest(".dwco-gallery-item");
        var $gallery = $item.closest(".dwco-gallery");
        $item.fadeOut(300, function () {
          $(this).remove();
          $gallery.find("input[type='hidden']").first().trigger("dwco-condition-change");
        });
      });

    $(document)
      .off("click.dwco-gallery-edit")
      .on("click.dwco-gallery-edit", ".dwco-gallery-item-overlay", function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $item = $(this).closest(".dwco-gallery-item");
        var $gallery = $item.closest(".dwco-gallery");
        var frame = wp.media({
          title: dwcoSettings.messages.replaceImage || "Replace",
          button: { text: dwcoSettings.messages.useImage || "Use" },
          library: { type: "image" },
          multiple: false,
        });
        frame.on("select", function () {
          var att = frame.state().get("selection").first().toJSON();
          $item
            .attr("data-attachment-id", att.id)
            .find("img")
            .attr("src", att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url);
          $item.find("input[type='hidden']").val(att.id);
          $gallery.find("input[type='hidden']").first().trigger("dwco-condition-change");
        });
        frame.open();
      });
  }

  function getGalleryInputName($gallery) {
    var $input = $gallery.find("input[type='hidden']").first();
    if ($input.length) return $input.attr("name");

    var galleryId = $gallery.data("gallery-id") || "gallery";
    var $repeaterItem = $gallery.closest(".dwco-sortable-item");
    var $repeater = $gallery.closest(".dwco-repeater");

    if ($repeaterItem.length && $repeater.length) {
      var $list = $repeaterItem.parent();
      var $items = $list.children(".dwco-sortable-item");
      var itemIndex = $items.index($repeaterItem) + 1;
      var repeaterId = $repeater.data("repeater-id");
      var fieldId = galleryId.indexOf("_") > -1 ? galleryId.split("_")[0] : galleryId;
      return dwcoSettings.optionName + "[" + repeaterId + "][" + itemIndex + "][" + fieldId + "][]";
    }
    return dwcoSettings.optionName + "[" + galleryId + "][]";
  }

  function initGallerySortable() {
    $(".dwco-gallery-grid").each(function () {
      var $grid = $(this);
      if ($grid.data("dwco-gallery-sortable")) return;
      $grid.sortable({
        items: ".dwco-gallery-item:not(.dwco-gallery-add)",
        handle: ".dwco-gallery-item-inner",
        placeholder: "dwco-gallery-item ui-sortable-placeholder",
        tolerance: "pointer",
        update: function () {
          $grid.find("input[type='hidden']").first().trigger("dwco-condition-change");
        },
      });
      $grid.data("dwco-gallery-sortable", true);
    });
  }

  // ==================== RANGE SLIDER ====================

  function initRangeSliders() {
    $(document)
      .off("input.dwco-range")
      .on("input.dwco-range", ".dwco-range-slider", function () {
        var $s = $(this);
        var val = $s.val();
        var min = parseFloat($s.attr("min")) || 0;
        var max = parseFloat($s.attr("max")) || 100;
        var pct = max - min > 0 ? ((val - min) / (max - min)) * 100 : 0;
        $s.css("--dwco-range-percent", pct + "%");
        var $w = $s.closest(".dwco-range-slider-wrapper");
        $w.find(".dwco-range-fill").css("width", pct + "%");
        $w.find(".dwco-range-thumb").css("left", pct + "%");
        $s.closest(".dwco-range-field").find(".dwco-range-number").text(val);
      });

    $(document)
      .off("change.dwco-range")
      .on("change.dwco-range", ".dwco-range-slider", function () {
        $(this).trigger("dwco-condition-change");
      });
  }

  // ==================== PASSWORD TOGGLE ====================

  $(document).on("click", ".dwco-password-toggle", function () {
    var $btn = $(this);
    var $input = $btn.siblings(".dwco-input");
    var isPass = $input.attr("type") === "password";
    $input.attr("type", isPass ? "text" : "password");
    $btn.toggleClass("dwco-password-visible", isPass);
  });

  // ==================== CODE EDITOR ====================

  function initCodeEditors() {
    $(".dwco-code-textarea").each(function () {
      var $ta = $(this);
      if ($ta.data("dwco-code-initialized")) return;
      $ta.data("dwco-code-initialized", true);
      $ta.on("keydown", function (e) {
        if (e.key === "Tab") {
          e.preventDefault();
          var s = this.selectionStart;
          var end = this.selectionEnd;
          this.value = this.value.substring(0, s) + "    " + this.value.substring(end);
          this.selectionStart = this.selectionEnd = s + 4;
          $(this).trigger("input");
        }
      });
      $ta.on("input change scroll", function () {
        updateLineNumbers($ta);
      });
      updateLineNumbers($ta);
      $ta.on("scroll", function () {
        $(this).closest(".dwco-code-body").find(".dwco-code-lines").scrollTop($(this).scrollTop());
      });
    });
  }

  function updateLineNumbers($ta) {
    var $body = $ta.closest(".dwco-code-body");
    var $lines = $body.find(".dwco-code-lines");
    var count = $ta.val().split("\n").length;
    if (count !== $lines.children("span").length) {
      var h = "";
      for (var i = 1; i <= count; i++) h += "<span>" + i + "</span>";
      $lines.html(h);
    }
  }

  $(document).on("click", ".dwco-code-copy", function () {
    var $btn = $(this);
    var $ta = $btn.closest(".dwco-code-editor").find(".dwco-code-textarea");
    var code = $ta.val();
    if (!code) return;
    if (navigator.clipboard) {
      navigator.clipboard.writeText(code).then(function () {
        showCopySuccess($btn);
      }).catch(function () {
        fallbackCopy($ta);
        showCopySuccess($btn);
      });
    } else {
      fallbackCopy($ta);
      showCopySuccess($btn);
    }
  });

  function fallbackCopy($ta) {
    $ta.select();
    document.execCommand("copy");
    $ta.blur();
  }

  function showCopySuccess($btn) {
    var orig = $btn.html();
    $btn.html(repIcon("check")).addClass("dwco-code-copied");
    setTimeout(function () {
      $btn.html(orig).removeClass("dwco-code-copied");
    }, 1500);
  }

  // ==================== INFO COPY BUTTON ====================

  $(document).on("click", ".dwco-info-copy-btn", function () {
    var $btn = $(this);
    var text = $btn.data("copy");
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () {
        $btn.addClass("dwco-copied");
        showToast(dwcoSettings.messages.copySuccessful, "success");
        setTimeout(function () {
          $btn.removeClass("dwco-copied");
        }, 1500);
      });
    } else {
      var $temp = $("<input>");
      $("body").append($temp);
      $temp.val(text).select();
      document.execCommand("copy");
      $temp.remove();
      $btn.addClass("dwco-copied");
      showToast(dwcoSettings.messages.copySuccessful, "success");
      setTimeout(function () {
        $btn.removeClass("dwco-copied");
      }, 1500);
    }
  });

  // ==================== AUTO-SAVE ====================

  var autoSaveEnabled = dwcoSettings.autoSave || false;
  var autoSaveTimer = null;

  function startAutoSave() {
    if (autoSaveTimer) return;
    autoSaveTimer = setTimeout(function () {
      autoSaveTimer = null;
      if (hasUnsavedChanges) autoSaveSettings();
    }, 60000);
  }

  function autoSaveSettings() {
    $.ajax({
      url: dwcoSettings.ajax_url,
      method: "POST",
      data: {
        action: dwcoSettings.saveAction,
        data: $("#dwco-settings-form").serialize(),
        nonce: dwcoSettings.saveNonce,
      },
      success: function (response) {
        if (response.success) {
          hasUnsavedChanges = false;
          var $toast = $(
            '<div class="dwco-auto-save-toast"><span class="dwco-auto-save-icon">✓</span>' +
            (dwcoSettings.messages.autoSaved || "Auto-saved") + "</div>",
          );
          $("body").append($toast);
          setTimeout(function () {
            $toast.addClass("show");
          }, 10);
          setTimeout(function () {
            $toast.removeClass("show");
            setTimeout(function () {
              $toast.remove();
            }, 300);
          }, 2000);
        }
      },
      error: function () {
        hasUnsavedChanges = true;
        showToast(dwcoSettings.messages.error, "error");
      },
    });
  }

  if (autoSaveEnabled) {
    $("#dwco-settings-form").on("change input", "input, textarea, select", function () {
      hasUnsavedChanges = true;
      startAutoSave();
    });

    $(window).off("beforeunload.dwco-autosave").on("beforeunload.dwco-autosave", function () {
      if (hasUnsavedChanges) {
        return dwcoSettings.messages.unsavedChanges || "You have unsaved changes.";
      }
    });
  }

  // ==================== INITIALIZATION ====================

  initColorPickers();
  initConditionalLogic();
  initMultiSelects();
  initGalleryFields();
  initGallerySortable();
  initRangeSliders();
  initCodeEditors();
  initRepeaterSortables();
  initLiveTitles();
});