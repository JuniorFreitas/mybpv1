package security

import (
	"regexp"
	"strings"
)

var (
	cpfRegex    = regexp.MustCompile(`\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b`)
	secretRegex = regexp.MustCompile(`(?i)(authorization[:=]\s*(?:bearer\s+|basic\s+)?|bearer\s+|cookie[:=]\s*|set-cookie[:=]\s*|password[:=]\s*|senha[:=]\s*|token[:=]\s*|secret[:=]\s*)([^\s,;]+)`)
)

// SanitizeMessage mascara CPFs, cookies, senhas e tokens antes de logar ou reportar erros.
func SanitizeMessage(msg string, maxLen int) string {
	clean := strings.TrimSpace(msg)
	if clean == "" {
		return ""
	}
	clean = cpfRegex.ReplaceAllString(clean, "***.***.***-**")
	clean = secretRegex.ReplaceAllString(clean, "${1}[REDACTED]")
	if maxLen > 3 && len(clean) > maxLen {
		clean = clean[:maxLen-3] + "..."
	}
	return clean
}

// MaskCPF retorna formato padronizado ***.456.***-01 para exibição em prévia.
func MaskCPF(raw string) string {
	var digits strings.Builder
	for _, r := range raw {
		if r >= '0' && r <= '9' {
			digits.WriteRune(r)
		}
	}
	d := digits.String()
	if len(d) != 11 {
		return "***.***.***-**"
	}
	return "***." + d[3:6] + ".***-" + d[9:11]
}
