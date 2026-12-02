#!/bin/bash
# shellcheck disable=SC2034	# "source"d by run_migrations()

[[ -z ${ALLSKY_VARIABLE_SET} ]] && source "${ALLSKY_HOME}/variables.sh"

# Website configuration, ConfigVersion 7 (v2026.12.01):
#	Added "homePage.language".

function migrate()
{
	local FILE="${1}"  TEMP

	# Add "language" after "title", unless it's already there.
	if [[ "$( jq '.homePage | has("language")' "${FILE}" 2>/dev/null )" != "true" ]] ; then
		TEMP="/tmp/$$"
		jq --indent 4 '
			if (.homePage | has("language")) then .
			else .homePage |= (reduce to_entries[] as $e ({};
				. + {($e.key): $e.value}
				+ (if $e.key == "title" then {"language": "auto"} else {} end)))
			end' "${FILE}" > "${TEMP}"
		if [[ $? -eq 0 ]]; then
			# cp so it keeps ${FILE}'s attributes
			cp "${TEMP}" "${FILE}" && rm -f "${TEMP}"
		else
			rm -f "${TEMP}"
		fi
	fi

	# Like before migrations had their own files, these steps don't stop on errors.
	return 0
}
