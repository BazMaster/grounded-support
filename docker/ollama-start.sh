#!/bin/sh
# Starts Ollama and downloads the models on the first run.
set -e

ollama serve &
until ollama list >/dev/null 2>&1; do sleep 1; done

for model in ${OLLAMA_MODELS_TO_PULL}; do
    ollama show "$model" >/dev/null 2>&1 || ollama pull "$model"
done

touch /tmp/models-ready
wait
