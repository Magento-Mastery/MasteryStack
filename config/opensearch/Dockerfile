ARG OS_VERSION=2.19.0
FROM opensearchproject/opensearch:${OS_VERSION}
# Plugins required by Magento 2
RUN /usr/share/opensearch/bin/opensearch-plugin install --batch analysis-icu analysis-phonetic
