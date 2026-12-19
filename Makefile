BUNDLE = GranamSerbianVocativeBundle
CORE_VERSION = 1.0.4
CORE_DIR ?= var/core-$(CORE_VERSION)

include $(CORE_DIR)/tools/plugin.mk

var/core-$(CORE_VERSION)/tools/plugin.mk:
	git clone --quiet --depth 1 --branch $(CORE_VERSION) https://github.com/granam/mautic-vocative-core.git var/core-$(CORE_VERSION)

# The names have no namespace, so they are copied as they are. The licenses have to stay with the copy.
LIBRARY_SOURCE = $(CELL_DIR)/vendor/granam/serbian-vocative
library::
	$(BUNDLE_LIBRARY) $(LIBRARY_SOURCE)/src 'Granam\SerbianVocative' Library '$(BUNDLE_NAMESPACE)\Library' \
		SerbianName.php Gender.php
	mkdir -p Library/data
	cp $(LIBRARY_SOURCE)/src/data/names.php $(LIBRARY_SOURCE)/src/data/LICENSE-startit Library/data/
	cp $(LIBRARY_SOURCE)/LICENSE Library/
