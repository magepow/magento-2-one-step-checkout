/**
 * @copyright Copyright © 2020 Magepow. All rights reserved.
 * @author    @copyright Copyright (c) 2014 Magepow (<https://www.magepow.com>)
 * @license   <https://www.magepow.com/license-agreement.html>
 * @Author:   magepow<support@magepow.com>
 * @github:   <https://github.com/magepow>
 */
define([
    'jquery',
    'uiClass',
    'uiRegistry'
], function ($, Class, registry) {
    'use strict';

    var checkoutConfig = window.checkoutConfig || {},
        mageConfig = checkoutConfig.mageConfig || {},
        autocompleteConfig = mageConfig.autocomplete || {},
        specificCountry = autocompleteConfig.google_default_country,
        elementFields = ['street', 'country_id', 'city', 'region', 'region_id', 'region_id_input', 'postcode'],
        componentForm = {
            street_number: 'short_name',
            route: 'long_name',
            neighborhood: 'long_name',
            administrative_area_level_2: 'short_name',
            locality: 'long_name',
            administrative_area_level_1: 'long_name',
            country: 'short_name',
            postal_code: 'short_name'
        },
        isUsedMaterialDesign = mageConfig.isUsedMaterialDesign;

    return Class.extend({
        initialize: function (fieldsetName) {
            this._super();

            this.initAddressElements(fieldsetName)
                .initAutoComplete();

            return this;
        },

        initAddressElements: function (fieldsetName) {
            var self = this;

            this.addressElements = {};

            $.each(elementFields, function (index, field) {
                var fieldElement = registry.async(fieldsetName + '.' + field)();

                if (!fieldElement) {
                    return;
                }

                if (field === 'street' && typeof fieldElement.elems === 'function') {
                    $.each(fieldElement.elems(), function (key, elem) {
                        if (key === 0) {
                            fieldElement = elem;
                            self.inputSelector = document.getElementById(elem.uid);
                            self.geolocateSelector = $('#' + elem.uid + '-geolocation');
                            return false;
                        }
                    });
                }
                if (typeof fieldElement !== 'undefined') {
                    self.addressElements[field] = fieldElement;
                }
            });

            return this;
        },

        initAutoComplete: function () {
            var options;

            if (this.inputSelector &&
                typeof window.google !== 'undefined' &&
                window.google.maps &&
                window.google.maps.places
            ) {
                options = {
                    types: ['geocode']
                };

                if (specificCountry) {
                    options.componentRestrictions = {country: specificCountry};
                }

                this.autoComplete = new window.google.maps.places.Autocomplete(this.inputSelector, options);
                if (isUsedMaterialDesign) {
                    $(this.inputSelector).attr('placeholder', '');
                }

                this.autoComplete.addListener('place_changed', this.placeChangedListener.bind(this));

                if (this.geolocateSelector.length) {
                    this.geolocateSelector.on('click', this.getCurrentLocation.bind(this));
                }
            }

            return this;
        },

        placeChangedListener: function () {
            var place = this.autoComplete.getPlace();

            this.unserializeAddress(place);
        },

        unserializeAddress: function (place) {
            var responseComponents = this.initResponseComponents(),
                addressComponents = place && place.address_components ? place.address_components : [],
                i,
                addressType,
                addressValue;

            for (i = 0; i < addressComponents.length; i++) {
                addressType = addressComponents[i].types[0];

                if (!componentForm.hasOwnProperty(addressType)) {
                    continue;
                }

                addressValue = addressComponents[i][componentForm[addressType]];

                if ($.inArray(addressType, ['street_number', 'route', 'administrative_area_level_2']) !== -1) {
                    responseComponents.street += (responseComponents.street !== '' ? ', ' : '') + addressValue;
                }
                if (addressType === 'locality') {
                    responseComponents.city = addressValue;
                }
                if (addressType === 'administrative_area_level_1') {
                    responseComponents.region = addressValue;
                    responseComponents.region_id = addressValue;
                    responseComponents.region_id_input = addressValue;
                }
                if (addressType === 'country') {
                    responseComponents.country_id = addressValue;
                }
                if (addressType === 'postal_code') {
                    responseComponents.postcode = addressValue;
                }
            }
            if (place && place.hasOwnProperty('name')) {
                responseComponents.street = place.name;
            }

            this.fillInAddress(responseComponents);
        },

        fillInAddress: function (components) {
            var self = this;

            $.each(this.addressElements, function (index, element) {
                if (!element.visible() || !components.hasOwnProperty(index)) {
                    return;
                }

                if (index === 'region_id') {
                    $.each(element.options(), function (key, option) {
                        if (components[index] === option.label) {
                            element.value(option.value);
                            return false;
                        }
                    });

                    return;
                }

                element.value(components[index]);
                if (index === 'street' && self.inputSelector) {
                    self.inputSelector.value = components[index];
                }
            });
        },

        geolocate: function () {
            var self = this;

            if (navigator.geolocation && this.autoComplete) {
                navigator.geolocation.getCurrentPosition(function (position) {
                    var geolocation = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        },
                        circle = new window.google.maps.Circle({
                            center: geolocation,
                            radius: position.coords.accuracy
                        });

                    self.autoComplete.setBounds(circle.getBounds());
                });
            }
        },

        getCurrentLocation: function () {
            var self = this;

            if (navigator.geolocation && typeof window.google !== 'undefined' && window.google.maps) {
                navigator.geolocation.getCurrentPosition(function (position) {
                    var geocoder = new window.google.maps.Geocoder(),
                        location = new window.google.maps.LatLng(
                            position.coords.latitude,
                            position.coords.longitude
                        );

                    geocoder.geocode({'location': location}, function (results, status) {
                        if (status === window.google.maps.GeocoderStatus.OK && results.length) {
                            self.unserializeAddress(results[0]);
                        }
                    });
                });
            }
        },

        initResponseComponents: function () {
            return {
                street: '',
                country_id: '',
                region: '',
                region_id: '',
                region_id_input: '',
                city: '',
                postcode: ''
            };
        }
    });
});
