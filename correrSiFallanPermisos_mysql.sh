#!/bin/bash

sed -i.bak 's/DEFINER=`[^`]*`@`[^`]*`//g' dump.sql
