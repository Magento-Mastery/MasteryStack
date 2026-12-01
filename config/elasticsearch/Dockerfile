ARG ES_VERSION=8.17.0
FROM docker.elastic.co/elasticsearch/elasticsearch:${ES_VERSION}
# Plugins required by Magento 2
RUN bin/elasticsearch-plugin install --batch analysis-icu analysis-phonetic
