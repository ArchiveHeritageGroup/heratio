# OAI-PMH schemas

Offline copies of the published schemas that tests/Feature/OaiPmhProviderTest.php validates Heratio's OAI-PMH responses against, so the check needs no network.

| File | Schema | Source |
| --- | --- | --- |
| OAI-PMH.xsd | OAI-PMH 2.0 protocol responses | https://www.openarchives.org/OAI/2.0/OAI-PMH.xsd |
| oai_dc.xsd | OAI-PMH Dublin Core container | https://www.openarchives.org/OAI/2.0/oai_dc.xsd |
| oai-identifier.xsd | OAI-PMH 2.0 oai-identifier description | https://www.openarchives.org/OAI/2.0/oai-identifier.xsd |
| simpledc20021212.xsd | Simple Dublin Core elements (DCMI) | https://dublincore.org/schemas/xmls/simpledc20021212.xsd |
| xml.xsd | The xml: namespace (W3C) | https://www.w3.org/2001/xml.xsd |
| responses.xsd | Driver that imports the three OAI schemas together (written for these tests) | - |

Each schema remains under its publisher's terms. They are bundled unchanged except for the import locations, which point at the copies here.
